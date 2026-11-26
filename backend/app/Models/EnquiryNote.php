<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Internal note on a lead (B10). Never shown to the visitor. */
class EnquiryNote extends Model
{
    protected $fillable = ['note'];

    public function author(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
