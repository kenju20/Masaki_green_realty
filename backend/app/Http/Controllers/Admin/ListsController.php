<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\BlogCategory;
use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Support\ActivityLog;
use App\Support\Locations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Categories, amenities, locations and price display options, managed by admins (B5, F18). Items are switched off,
 * never deleted, so existing listings keep them. Category slugs drive the form rules
 * (DEC-092), so a category's slug doesn't change after it is created.
 * Locations typed in by agents on the listing form are reviewed here: approve, rename or merge
 * (B21, DEC-124). Adding and editing use the same duplicate check as the listing form.
 */
class ListsController extends Controller
{
    private const LISTS = [
        'categories' => ['model' => Category::class, 'title' => 'Categories', 'one' => 'category'],
        'amenities' => ['model' => Amenity::class, 'title' => 'Amenities', 'one' => 'amenity'],
        'locations' => ['model' => Location::class, 'title' => 'Locations', 'one' => 'location'],
        // DEC-039, DEC-099: renamed or new options show on the site as the listing's price terms
        'price-display' => ['model' => PriceDisplayOption::class, 'title' => 'Price display', 'one' => 'price display option'],
        // Insights categories (B13a, DEC-111)
        'insight-categories' => ['model' => BlogCategory::class, 'title' => 'Insights categories', 'one' => 'Insights category'],
    ];

    public function index(Request $request, string $list): View
    {
        $cfg = $this->cfg($list);
        $review = $list === 'locations' && $request->query('show') === 'review';
        $items = match ($list) {
            'locations' => Location::with('creator:id,name')->withCount(['properties' => fn ($q) => $q->withTrashed()])
                ->when($review, fn ($q) => $q->where('is_reviewed', false))
                ->orderBy('region')->orderBy('city')->orderBy('area')->get(),
            'price-display' => PriceDisplayOption::orderBy('sort_order')->orderBy('label')->get(),
            default => $cfg['model']::orderBy('sort_order')->orderBy('name')->get(),
        };
        $extra = [];
        if ($list === 'locations') {
            $extra = [
                'review' => $review,
                'reviewCount' => Location::where('is_reviewed', false)->count(),
                // Merge targets: reviewed locations only, the switched-off ones marked
                'mergeTargets' => Location::where('is_reviewed', true)->orderBy('region')->orderBy('city')->orderBy('area')->get(),
                // Which listings use each unreviewed location (for the Needs review list)
                'usedBy' => \App\Models\Property::withTrashed()->whereIn('location_id', $items->where('is_reviewed', false)->pluck('id'))
                    ->get(['id', 'reference', 'location_id', 'deleted_at'])->groupBy('location_id'),
            ];
        }

        return view('admin.lists.index', ['list' => $list, 'cfg' => $cfg, 'items' => $items, 'lists' => self::LISTS] + $extra);
    }

    /** Approve a location an agent typed in (B21): it can then be used by everyone and published. */
    public function approveLocation(Request $request, int $id): RedirectResponse
    {
        $l = Location::findOrFail($id);
        $l->is_reviewed = true;
        $l->save();
        ActivityLog::record($request->user(), 'list.locations.approved', $l, ['label' => $l->label()]);

        return back()->with('status', "{$l->label()} approved.");
    }

    /** Merge one location into another: its listings move, then the row is deleted (B21, DEC-124). */
    public function mergeLocation(Request $request, int $id): RedirectResponse
    {
        $from = Location::findOrFail($id);
        $data = $request->validate(['into' => ['required', 'integer', Rule::exists('locations', 'id')->where('is_reviewed', true), Rule::notIn([$from->id])]],
            ['into.required' => 'Choose the location to merge into.', 'into.not_in' => 'Choose a different location to merge into.',
                'into.exists' => 'Merge into a reviewed location, so listings never end up on an unreviewed one.']);
        $into = Location::findOrFail($data['into']);
        $label = $from->label();
        $moved = Locations::merge($from, $into, $request->user());

        return back()->with('status', "Merged {$label} into {$into->label()} ({$moved} ".Str::plural('listing', $moved).' moved).');
    }

    public function store(Request $request, string $list): RedirectResponse
    {
        $cfg = $this->cfg($list);
        $data = $this->validated($request, $list);
        $item = new $cfg['model']($data);
        if ($list === 'price-display') {
            $item->code = $this->code($data['label']);
            $item->shows_price = $request->boolean('shows_price', true); // set once; the site relies on it
        } elseif ($list === 'locations') {
            $item->slug = Locations::slug($data['area'], $data['city'], $data['region']);
            $item->is_reviewed = true; // added by an admin: live at once (DEC-124)
            $item->created_by = $request->user()->id;
        } else {
            $item->slug = $this->slug($list, $data);
        }
        $item->is_active = true;
        $item->save();
        ActivityLog::record($request->user(), "list.{$list}.created", $item, $data);

        return back()->with('status', ucfirst($cfg['one']).' added.');
    }

    public function update(Request $request, string $list, int $id): RedirectResponse
    {
        $cfg = $this->cfg($list);
        $item = $cfg['model']::findOrFail($id);
        $data = $this->validated($request, $list, $item->id);
        $item->fill($data);
        $item->is_active = $request->boolean('is_active');
        if ($list === 'locations' && ! $item->is_reviewed) {
            // Renaming an agent's location approves it. It has never been public, so its slug may follow the new name.
            if ($item->isDirty(['area', 'city', 'region'])) {
                $item->slug = Locations::slug($item->area, $item->city, $item->region, $item->id);
            }
            $item->is_reviewed = true;
            $data['approved'] = true;
        }
        if ($list === 'price-display' && ! $item->is_active
            && ! PriceDisplayOption::where('is_active', true)->whereKeyNot($item->id)->exists()) {
            return back()->withErrors(['is_active' => 'At least one price display option must stay on: the listing form needs one.']);
        }
        $item->save();
        ActivityLog::record($request->user(), "list.{$list}.updated", $item, $data + ['is_active' => $item->is_active]);

        return back()->with('status', ucfirst($cfg['one']).' updated.');
    }

    private function cfg(string $list): array
    {
        abort_unless(isset(self::LISTS[$list]), 404);

        return self::LISTS[$list];
    }

    private function validated(Request $request, string $list, ?int $ignore = null): array
    {
        $sort = ['sort_order' => ['nullable', 'integer', 'min:0', 'max:9999']];
        $data = match ($list) {
            'locations' => $this->validatedLocation($request, $sort, $ignore),
            'amenities' => $request->validate($sort + ['name' => ['required', 'string', 'max:80', Rule::unique('amenities')->ignore($ignore)]]),
            'insight-categories' => $request->validate($sort + ['name' => ['required', 'string', 'max:80', Rule::unique('blog_categories')->ignore($ignore)]]),
            'price-display' => $request->validate($sort + ['label' => ['required', 'string', 'max:80', Rule::unique('price_display_options', 'label')->ignore($ignore)]]),
            default => $request->validate($sort + ['name' => ['required', 'string', 'max:80']]),
        };
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    /** Same cleaning and duplicate check as the listing form (B21): capitals and extra spaces don't make a new area. */
    private function validatedLocation(Request $request, array $sort, ?int $ignore): array
    {
        $request->merge(collect(['region', 'city', 'area'])
            ->filter(fn ($k) => is_string($request->input($k)))
            ->mapWithKeys(fn ($k) => [$k => Locations::clean($request->input($k))])->all());
        $data = $request->validate($sort + [
            'region' => ['required', 'string', 'max:'.Locations::MAX['region']],
            'city' => ['required', 'string', 'max:'.Locations::MAX['city']],
            'area' => ['required', 'string', 'max:'.Locations::MAX['area']],
        ]);
        $match = Locations::findMatch($data['area'], $data['city'], $data['region'], $ignore);
        if ($match) {
            throw \Illuminate\Validation\ValidationException::withMessages(['area' => $match->is_active
                ? "{$match->label()} is already in the list."
                : "{$match->label()} is already in the list but switched off. Tick \"On\" on its row to use it again."]);
        }

        return $data;
    }

    /** A unique code from the label, e.g. "Open to offers" → open_to_offers. Never changes afterwards. */
    private function code(string $label): string
    {
        $base = Str::slug($label, '_') ?: 'option';
        $code = $base;
        for ($i = 2; PriceDisplayOption::where('code', $code)->exists(); $i++) {
            $code = $base.'_'.$i;
        }

        return $code;
    }

    /** Slug for categories, amenities and Insights categories. Locations use Locations::slug() (shared with the listing form). */
    private function slug(string $list, array $data): string
    {
        $model = self::LISTS[$list]['model'];
        $base = Str::slug($data['name']) ?: 'item';
        $slug = $base;
        for ($i = 2; $model::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
