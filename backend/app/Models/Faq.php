<?php

namespace App\Models;

use App\Support\ArticleText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One FAQ question and answer (B13b, DEC-112). The answer uses the simple editor (DEC-110). */
class Faq extends Model
{
    protected $fillable = ['faq_group_id', 'question', 'answer', 'sort_order'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FaqGroup::class, 'faq_group_id');
    }

    public function publicData(): array
    {
        $blocks = ArticleText::toBlocks($this->answer);
        // `a`: plain text as the website's accordion uses today; `blocks`: for answers with lists
        $plain = implode("\n\n", array_map(fn ($b) => $b['p'] ?? $b['h'] ?? implode("\n", array_map(fn ($i) => '• '.$i, $b['list'] ?? [])), $blocks));

        return ['q' => $this->question, 'a' => $plain, 'blocks' => $blocks];
    }
}
