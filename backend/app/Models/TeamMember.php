<?php

namespace App\Models;

use App\Support\ArticleText;
use App\Support\ImageProcessor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** About page team member (B13b; DEC-024, DEC-043 to DEC-046, DEC-112). Bio paragraphs separated by blank lines. */
class TeamMember extends Model
{
    public const PHOTO_SIZES = [400, 800];

    protected $fillable = ['name', 'title', 'bio', 'sort_order'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function photoUrl(int $width = 800): ?string
    {
        return $this->photo_path ? Storage::disk('uploads')->url(ImageProcessor::sizePath($this->photo_path, $width)) : null;
    }

    /** @return list<string> */
    public function bioParagraphs(): array
    {
        return array_values(array_map(fn ($b) => $b['p'] ?? $b['h'] ?? implode(' ', $b['list'] ?? []), ArticleText::toBlocks($this->bio)));
    }

    public function publicData(): array
    {
        return [
            'name' => $this->name,
            'role' => $this->title,
            'bio' => $this->bioParagraphs(),
            'photo' => $this->photo_path ? ['url' => $this->photoUrl(800), 'small' => $this->photoUrl(400)] : null,
        ];
    }
}
