<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\BlogCategory;
use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Categories, amenities, locations and price display options, managed by admins (B5, F18). Items are switched off,
 * never deleted, so existing listings keep them. Category slugs drive the form rules
 * (DEC-092), so a category's slug doesn't change after it is created.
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

    public function index(string $list): View
    {
        $cfg = $this->cfg($list);
        $items = match ($list) {
            'locations' => Location::orderBy('region')->orderBy('city')->orderBy('area')->get(),
            'price-display' => PriceDisplayOption::orderBy('sort_order')->orderBy('label')->get(),
            default => $cfg['model']::orderBy('sort_order')->orderBy('name')->get(),
        };

        return view('admin.lists.index', ['list' => $list, 'cfg' => $cfg, 'items' => $items, 'lists' => self::LISTS]);
    }

    public function store(Request $request, string $list): RedirectResponse
    {
        $cfg = $this->cfg($list);
        $data = $this->validated($request, $list);
        $item = new $cfg['model']($data);
        if ($list === 'price-display') {
            $item->code = $this->code($data['label']);
            $item->shows_price = $request->boolean('shows_price', true); // set once; the site relies on it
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
            'locations' => $request->validate($sort + [
                'region' => ['required', 'string', 'max:80'],
                'city' => ['required', 'string', 'max:80'],
                'area' => ['required', 'string', 'max:120',
                    Rule::unique('locations')->where(fn ($q) => $q->where('region', $request->input('region'))->where('city', $request->input('city')))->ignore($ignore)],
            ], ['area.unique' => 'This area is already in the list for that city.']),
            'amenities' => $request->validate($sort + ['name' => ['required', 'string', 'max:80', Rule::unique('amenities')->ignore($ignore)]]),
            'insight-categories' => $request->validate($sort + ['name' => ['required', 'string', 'max:80', Rule::unique('blog_categories')->ignore($ignore)]]),
            'price-display' => $request->validate($sort + ['label' => ['required', 'string', 'max:80', Rule::unique('price_display_options', 'label')->ignore($ignore)]]),
            default => $request->validate($sort + ['name' => ['required', 'string', 'max:80']]),
        };
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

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

    private function slug(string $list, array $data): string
    {
        $model = self::LISTS[$list]['model'];
        $base = Str::slug($list === 'locations' ? $data['area'].'-'.($data['city'] === $data['region'] ? $data['region'] : $data['city']) : $data['name']) ?: 'item';
        $slug = $base;
        for ($i = 2; $model::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
