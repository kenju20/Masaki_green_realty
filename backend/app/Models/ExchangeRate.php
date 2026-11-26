<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A TZS per USD rate (B8): from the Bank of Tanzania ('bot') or entered by the Super admin ('manual'). */
class ExchangeRate extends Model
{
    protected $fillable = ['rate', 'source', 'rate_date', 'fetched_at'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:6', 'rate_date' => 'date', 'fetched_at' => 'datetime'];
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}
