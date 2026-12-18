<?php

namespace App\Models;

use App\Enums\Trail\TrailTechnicity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'denivele_negatif',
        'altitude_min',
        'altitude_max',
        'is_loop',
        'city',
        'department',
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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'technicity' => TrailTechnicity::class,
            // decimal columns come back from PDO as strings; the API contract uses numbers.
            'latitude' => 'float',
            'longitude' => 'float',
            'distance' => 'float',
            'denivele' => 'integer',
            'denivele_negatif' => 'integer',
            'altitude_min' => 'integer',
            'altitude_max' => 'integer',
            'is_loop' => 'boolean',
            'is_race' => 'boolean',
            'race_start_at' => 'datetime',
            'race_end_at' => 'datetime',
            'race_cutoffs' => 'array',
            'race_aid_stations' => 'array',
            'is_fastpack' => 'boolean',
            'stages' => 'array',
        ];
    }

    /**
     * Load what every TrailResource needs: images, review count and average note.
     *
     * @param  Builder<Trail>  $query
     */
    public function scopeWithSummary(Builder $query): void
    {
        $query->with('images')->withCount('avis')->withAvg('avis', 'note');
    }

    /**
     * Same as the withSummary scope, for a model already retrieved.
     */
    public function loadSummary(): static
    {
        return $this->load('images')->loadCount('avis')->loadAvg('avis', 'note');
    }

    /**
     * Km-effort : km + D+ / 100 (convention trail).
     *
     * @return Attribute<float, never>
     */
    protected function kmEffort(): Attribute
    {
        return Attribute::get(fn (): float => round((float) $this->distance + ((int) $this->denivele) / 100, 1));
    }

    /**
     * Ratio D+ par km (m/km), null sans distance.
     *
     * @return Attribute<int|null, never>
     */
    protected function denivelePerKm(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->distance
            ? (int) round(((int) $this->denivele) / (float) $this->distance)
            : null);
    }

    /**
     * Durée en minutes : temps saisi, sinon km-effort x allure par défaut.
     *
     * @return Attribute<int, never>
     */
    protected function estimatedTime(): Attribute
    {
        return Attribute::get(fn (): int => $this->time_to_complete
            ? (int) $this->time_to_complete
            : (int) round($this->km_effort * self::DEFAULT_PACE_MIN_PER_KM_EFFORT));
    }

    /**
     * Fill the columns computed from the GPX, as returned by GpxService::parse().
     *
     * @param  array{distance: float, elevation_gain: float, elevation_loss: float, altitude_min: ?float, altitude_max: ?float, is_loop: bool, latitude: float, longitude: float}  $stats
     */
    public function fillGpxStats(array $stats): static
    {
        return $this->fill([
            'distance' => $stats['distance'],
            'denivele' => (int) round($stats['elevation_gain']),
            'denivele_negatif' => (int) round($stats['elevation_loss']),
            'altitude_min' => $stats['altitude_min'] === null ? null : (int) round($stats['altitude_min']),
            'altitude_max' => $stats['altitude_max'] === null ? null : (int) round($stats['altitude_max']),
            'is_loop' => $stats['is_loop'],
            'latitude' => $stats['latitude'],
            'longitude' => $stats['longitude'],
        ]);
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
        return $this->belongsToMany(TrailList::class, 'trail_lists', 'trail_id', 'list_id')->withTimestamps();
    }

    /**
     * Name of the relation used for scoped bindings (/trails/{trail}/avis/{avis}).
     * The default pluralizes the parameter, and "avis" is not an English word.
     *
     * @param  string  $childType
     */
    protected function childRouteBindingRelationshipName($childType): string
    {
        return $childType === 'avis' ? 'avis' : parent::childRouteBindingRelationshipName($childType);
    }
}
