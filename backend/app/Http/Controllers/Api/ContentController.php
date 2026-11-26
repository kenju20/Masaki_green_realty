<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FaqGroup;
use App\Models\Page;
use App\Models\TeamMember;
use Illuminate\Http\JsonResponse;

/** FAQ, legal pages and team for the website (B13b; read by the React pages in F26). */
class ContentController extends Controller
{
    public function faq(): JsonResponse
    {
        $groups = FaqGroup::where('is_active', true)->with(['faqs' => fn ($q) => $q->where('is_published', true)])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn ($g) => $g->faqs->isNotEmpty())
            ->map(fn ($g) => ['group' => $g->name, 'note' => $g->note, 'items' => $g->faqs->map->publicData()->values()])->values();

        return response()->json(['data' => $groups]);
    }

    public function page(string $key): JsonResponse
    {
        $page = Page::with('translations')->where('key', $key)->first();
        abort_unless(isset(Page::LEGAL[$key]) && $page && $page->text(), 404, 'Page not found.');

        return response()->json(['page' => $page->publicData()]);
    }

    public function team(): JsonResponse
    {
        return response()->json(['data' => TeamMember::where('is_published', true)->orderBy('sort_order')->orderBy('id')->get()->map->publicData()->values()]);
    }
}
