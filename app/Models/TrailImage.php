<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TrailImage extends Model
{
    protected $fillable = ['trail_id', 'path'];

    protected $appends = ['url'];

    public function trail(): BelongsTo
    {
        return $this->belongsTo(Trail::class);
    }

    /**
     * Public URL of the image (files live on the public disk).
     *
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => Storage::disk('public')->url($this->path));
    }
}
