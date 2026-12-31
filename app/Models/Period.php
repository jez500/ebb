<?php

namespace App\Models;

use App\Cycle\Day;
use App\Cycle\Span;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $starts_on Y-m-d
 * @property ?string $ends_on Y-m-d, or null while the period is going on
 * @property ?string $note one note for the whole period
 */
class Period extends Model
{
    protected $fillable = ['starts_on', 'ends_on', 'note'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toSpan(): Span
    {
        return new Span(
            Day::fromDate($this->starts_on),
            $this->ends_on === null ? null : Day::fromDate($this->ends_on),
            $this->id,
        );
    }
}
