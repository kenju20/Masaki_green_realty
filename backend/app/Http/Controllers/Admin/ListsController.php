<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Categories, amenities and locations, managed by admins (B5). Items are switched off,
 * never deleted, so existing listings keep them. Category slugs drive the form rules
 * (DEC-092), so a category's slug doesn't change after it is created.
 */
class ListsController extends Controller
{
    private const LISTS = [
        'categories' => ['model' => Category::class, 'title' => 'Categories', 'one' => 'category'],
        'amenities' => ['model' => Amenity::class, 'title' => 'Amenities', 'one' => 'amenity'],
        'locations' => ['model' => Location::class, 'title' => 'Locations', 'one' => 'location'],
    ];

    public function index(string $list): View
    {
        $cfg = $this->cfg($list);
        $items = $list === 'locations'
            ? Location::orderBy('region')->orderBy('city')->orderBy('area')->get()
            : $cfg['model']::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.lists.index', ['list' => $list, 'cfg' => $cfg, 'items' => $items, 'lists' => self::LISTS]);
    }

    public function store(Request $request, string $list): RedirectResponse
    {
        $cfg = $this->cfg($list);
        $data = $this->validated($request, $list);
        $item = new $cfg['model']($data);
        $item->slug = $this->slug($list, $data);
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
            default => $request->validate($sort + ['name' => ['required', 'string', 'max:80']]),
        };
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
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
