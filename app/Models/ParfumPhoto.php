<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParfumPhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'parfum_id',
        'path',
        'sort_order',
        'is_primary',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_primary' => 'boolean',
    ];

    public function parfum(): BelongsTo
    {
        return $this->belongsTo(Parfum::class);
    }
}
