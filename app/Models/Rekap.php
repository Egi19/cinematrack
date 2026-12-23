<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rekap extends Model
{
    protected $fillable = [
        'film_id',
        'bioskop_id',
        'nomor_studio',
        'capacity_seat',
        'total_show',
        'avail_1',
        'avail_2',
        'avail_3',
        'avail_4',
        'avail_5',
        'missed_1',
        'missed_2',
        'missed_3',
        'missed_4',
        'missed_5',
        'show_1',
        'show_2',
        'show_3',
        'show_4',
        'show_5',
        'tanggal_tayang',
        'total_penonton',
        'is_dropped',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_tayang' => 'date',
            'capacity_seat' => 'integer',
            'total_show' => 'integer',
            'avail_1' => 'integer',
            'avail_2' => 'integer',
            'avail_3' => 'integer',
            'avail_4' => 'integer',
            'avail_5' => 'integer',
            'missed_1' => 'boolean',
            'missed_2' => 'boolean',
            'missed_3' => 'boolean',
            'missed_4' => 'boolean',
            'missed_5' => 'boolean',
            'show_1' => 'integer',
            'show_2' => 'integer',
            'show_3' => 'integer',
            'show_4' => 'integer',
            'show_5' => 'integer',
            'total_penonton' => 'integer',
            'is_dropped' => 'boolean',
        ];
    }

    public function getMissedCountAttribute(): int
    {
        return (int) $this->missed_1
            + (int) $this->missed_2
            + (int) $this->missed_3
            + (int) $this->missed_4
            + (int) $this->missed_5;
    }

    public function getTrackedShowCountAttribute(): int
    {
        $count = 0;
        for ($i = 1; $i <= 5; $i++) {
            if (! $this->{"missed_{$i}"} && ($this->{"show_{$i}"} !== null || $this->{"avail_{$i}"} !== null)) {
                $count++;
            }
        }

        return $count;
    }

    public function getMaxCapacityAttribute(): int
    {
        if (! $this->capacity_seat || $this->capacity_seat <= 0) {
            return 0;
        }

        $shows = $this->total_show ?: ($this->tracked_show_count ?: 1);

        return $this->capacity_seat * $shows;
    }

    public function getOccupancyPercentAttribute(): float
    {
        $maxCap = $this->max_capacity;
        if ($maxCap <= 0) {
            return 0.0;
        }

        return round(($this->total_penonton / $maxCap) * 100, 1);
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    public function bioskop(): BelongsTo
    {
        return $this->belongsTo(Bioskop::class);
    }
}
