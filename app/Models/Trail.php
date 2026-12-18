<?php

namespace App\Models;

use App\Enums\Trail\TrailTechnicity;
use App\Observers\TrailObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use phpGPX\phpGPX;

#[ObservedBy([TrailObserver::class])]
class Trail extends Model
{
    use HasFactory;

    /**
     * Allure par défaut (minutes par km-effort) pour estimer la durée
     * quand le créateur n'a pas saisi de temps.
     */
    public const DEFAULT_PACE_MIN_PER_KM_EFFORT = 9;

    protected $fillable = [
        'title',
        'description',
        'latitude',
        'longitude',
        'trace',
        'distance',
        'technicity',
        'denivele',
        'time_to_complete',
        'is_race',
        'race_start_at',
        'race_end_at',
        'race_url',
        'race_cutoffs',
        'race_aid_stations',
        'is_fastpack',
        'stages',
    ];

    protected $with = [
        'avis'
    ];

    protected $casts = [
        'technicity' => TrailTechnicity::class,
        'distance' => 'float',
        'denivele' => 'integer',
        'is_race' => 'boolean',
        'race_start_at' => 'datetime',
        'race_end_at' => 'datetime',
        'race_cutoffs' => 'array',
        'race_aid_stations' => 'array',
        'is_fastpack' => 'boolean',
        'stages' => 'array',
    ];

    /**
     * Km-effort : km + D+ / 100 (convention trail).
     */
    public function getKmEffortAttribute(): float
    {
        return round((float) $this->distance + ((int) $this->denivele) / 100, 1);
    }

    /**
     * Ratio D+ par km (m/km).
     */
    public function getDenivelePerKmAttribute(): ?int
    {
        if (!$this->distance) {
            return null;
        }

        return (int) round(((int) $this->denivele) / (float) $this->distance);
    }

    /**
     * Durée estimée en minutes : temps saisi, sinon km-effort x allure par défaut.
     */
    public function getEstimatedTimeAttribute(): int
    {
        if ($this->time_to_complete) {
            return (int) $this->time_to_complete;
        }

        return (int) round($this->km_effort * self::DEFAULT_PACE_MIN_PER_KM_EFFORT);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(TrailImage::class);
    }

    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class);
    }

    public function lists(): BelongsToMany
    {
        return $this->belongsToMany(TrailList::class, 'trail_lists', 'list_id', 'trail_id')->withTimestamps();
    }

    public static function belongsToUser(string $id, User $user): Trail|null
    {
        return self::where('id', $id)->where('user_id', $user->getAttribute('id'))->first();
    }

    public static function getStatsForTrace(UploadedFile $file): array
    {
        try {
            $gpx = (new phpGPX())->load($file);

            foreach ($gpx->tracks as $track) {
                return [
                    'distance' => $track->stats->distance / 1000,
                    'denivele' => $track->stats->cumulativeElevationGain,
                    'latitude' => $track->stats->startedAtCoords['lat'],
                    'longitude' => $track->stats->startedAtCoords['lng'],
                ];
            }
        } catch (\Throwable $e) {
            Log::error('GPX parsing failed: '.$e->getMessage());
        }

        return [];
    }
}
