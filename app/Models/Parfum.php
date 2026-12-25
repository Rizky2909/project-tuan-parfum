<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parfum extends Model
{
    use HasFactory;

    protected $table = 'parfums';

    protected $fillable = [
        'nama',
        'kategori',
        'volume',
        'harga',
        'stok',
        'deskripsi',
        'foto',
    ];

    protected $casts = [
        'volume' => 'integer',
        'harga'  => 'integer',
        'stok'   => 'integer',
    ];

    public function photos(): HasMany
    {
        return $this->hasMany(ParfumPhoto::class)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function getGalleryPhotosAttribute(): array
    {
        $photos = $this->relationLoaded('photos')
            ? $this->photos
            : $this->photos()->get();

        $paths = $photos->pluck('path')->filter()->values()->all();

        if (empty($paths) && ! empty($this->foto)) {
            return [$this->foto];
        }

        return $paths;
    }

    public function getPrimaryFotoAttribute(): ?string
    {
        $gallery = $this->gallery_photos;
        return $gallery[0] ?? $this->foto;
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getHargaRupiahAttribute(): string
    {
        return 'Rp ' . number_format($this->harga, 0, ',', '.');
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stok <= 5;
    }
}
