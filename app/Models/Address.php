<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Address extends Model
{
    use HasFactory;

    public const SHIPPING_RATE_PER_KM = 2000;
    public const STORE_LAT = -0.8712;
    public const STORE_LNG = 100.3886;

    protected $fillable = [
        'user_id',
        'label',
        'nama_penerima',
        'no_hp',
        'alamat_lengkap',
        'kecamatan',
        'kota',
        'kode_pos',
        'patokan',
        'jarak_km',
        'latitude',
        'longitude',
        'maps_url',
        'is_default',
    ];

    protected $casts = [
        'jarak_km'   => 'integer',
        'latitude'   => 'float',
        'longitude'  => 'float',
        'is_default' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Estimasi jarak (km) dari Toko Tuan Parfum (Sungai Bangek, Koto Tangah, Padang)
     * berdasarkan kecamatan / wilayah alamat.
     */
    public static function estimateDistanceKmFromArea(?string $alamatLengkap, ?string $kecamatan, ?string $kota): int
    {
        $text = Str::lower(trim(($alamatLengkap ?? '') . ' ' . ($kecamatan ?? '')));
        $city = Str::lower(trim($kota ?? ''));

        $areaDistances = [
            'sungai bangek'      => 1,
            'balai gadang'       => 1,
            'koto tangah'        => 3,
            'nanggalo'           => 7,
            'kuranji'            => 8,
            'padang utara'       => 9,
            'pauh'               => 11,
            'padang barat'       => 12,
            'padang timur'       => 13,
            'padang selatan'     => 15,
            'lubuk begalung'     => 16,
            'lubuk kilangan'     => 18,
            'bungus'             => 28,
        ];

        foreach ($areaDistances as $area => $km) {
            if (Str::contains($text, $area)) {
                return $km;
            }
        }

        if ($city === '' || Str::contains($city, 'padang')) {
            return 10;
        }

        return 20;
    }

    public function getEstimatedJarakKmAttribute(): int
    {
        if ($this->jarak_km && $this->jarak_km > 0) {
            return (int) $this->jarak_km;
        }

        return self::estimateDistanceKmFromArea($this->alamat_lengkap, $this->kecamatan, $this->kota);
    }

    public function getEstimatedOngkirAttribute(): int
    {
        return $this->estimated_jarak_km * self::SHIPPING_RATE_PER_KM;
    }

    public function getHasPinnedMapAttribute(): bool
    {
        return ($this->latitude !== null && $this->longitude !== null) || !empty($this->maps_url);
    }

    public function getMapsLinkAttribute(): string
    {
        if (!empty($this->maps_url)) {
            return $this->maps_url;
        }

        if ($this->latitude !== null && $this->longitude !== null) {
            return "https://www.google.com/maps/search/?api=1&query={$this->latitude},{$this->longitude}";
        }

        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($this->alamat_lengkap . ', ' . $this->kecamatan . ', ' . $this->kota);
    }

    public function getFormattedFullAttribute(): string
    {
        $parts = [
            $this->alamat_lengkap,
            $this->patokan ? 'Patokan: ' . $this->patokan : null,
            'Kec. ' . $this->kecamatan,
            $this->kota,
            $this->kode_pos,
        ];

        return implode(', ', array_filter($parts));
    }
}
