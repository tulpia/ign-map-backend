<?php

namespace App\Models;

use App\Enums\Trail\TrailDifficulty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trail extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'latitude',
        'longitude',
        'trace',
        'distance',
        'difficulty',
        'denivele',
        'time_to_complete',
    ];

    protected $casts = [
        'difficulty' => TrailDifficulty::class,
        // decimal columns come back from PDO as strings; the API contract uses numbers.
        'latitude' => 'float',
        'longitude' => 'float',
        'distance' => 'float',
        'denivele' => 'integer',
    ];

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

    public static function belongsToUser(string $id, User $user): ?Trail
    {
        return self::where('id', $id)->where('user_id', $user->getAttribute('id'))->first();
    }
}
