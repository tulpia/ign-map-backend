<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Gel énergétique de référence (catalogue du calculateur de glucides).
 */
class Gel extends Model
{
    protected $fillable = [
        'brand',
        'name',
        'carbs_g',
        'sodium_mg',
        'caffeine_mg',
        'weight_g',
        'volume_ml',
        'source_url',
        'checked_at',
    ];

    protected $casts = [
        'carbs_g' => 'float',
        'sodium_mg' => 'integer',
        'caffeine_mg' => 'integer',
        'weight_g' => 'integer',
        'volume_ml' => 'integer',
        'checked_at' => 'date:Y-m-d',
    ];

    protected $hidden = ['created_at', 'updated_at'];
}
