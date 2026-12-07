<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'title',
        'type',
        'genre',
        'rating',
        'release_year',
        'description',
        'file_path',
        'is_available',
    ];

    protected $casts = [
        'rating' => 'float',
        'release_year' => 'integer',
        'is_available' => 'boolean',
    ];

    /**
     * Relasi Many-to-Many ke User (Koleksi Pengguna)
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Query Scope: Hanya media yang tersedia
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }
}
