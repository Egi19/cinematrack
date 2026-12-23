<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Film extends Model
{
    protected $fillable = ['judul_film'];

    public function rekaps(): HasMany
    {
        return $this->hasMany(Rekap::class);
    }

    /**
     * Daftar bioskop yang menayangkan film ini (pivot: film_bioskop).
     */
    public function bioskops(): BelongsToMany
    {
        return $this->belongsToMany(Bioskop::class, 'film_bioskop')->withTimestamps();
    }
}
