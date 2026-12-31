<?php

namespace App\Models;

use App\Cycle\Entry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $day Y-m-d
 */
class DayLog extends Model
{
    protected $fillable = ['day', 'flow', 'pain', 'relief', 'symptoms', 'moods', 'note'];

    protected function casts(): array
    {
        return [
            'flow' => 'integer',
            'pain' => 'integer',
            'relief' => 'boolean',
            'symptoms' => 'array',
            'moods' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toEntry(): Entry
    {
        return new Entry(
            $this->flow,
            $this->pain,
            $this->relief,
            $this->symptoms ?? [],
            $this->moods ?? [],
            $this->note ?? '',
        );
    }
}
