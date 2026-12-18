<?php

namespace App\Console\Commands;

use App\Models\Trail;
use App\Services\GeocodingService;
use Illuminate\Console\Command;

/**
 * Fill the town and department of trails from their start point.
 *
 * New trails are geocoded on store; this fills the trails created before, and
 * retries the ones whose geocoding failed.
 */
class GeocodeTrails extends Command
{
    /**
     * @var string
     */
    protected $signature = 'trails:geocode {--all : Geocode every trail, not only those without a town}';

    /**
     * @var string
     */
    protected $description = 'Reverse geocode the start point of trails (IGN Géoplateforme) to store their town and department';

    /**
     * Execute the console command.
     */
    public function handle(GeocodingService $geocodingService): int
    {
        $failed = 0;

        Trail::query()
            ->withoutEagerLoads()
            ->unless($this->option('all'), fn ($query) => $query->whereNull('city'))
            ->lazyById()
            ->each(function (Trail $trail) use ($geocodingService, &$failed) {
                $location = $geocodingService->reverse($trail->latitude, $trail->longitude);

                if (! $location) {
                    $this->warn("Trail #{$trail->id}: no town found, skipped.");
                    $failed++;

                    return;
                }

                $trail->update($location);
            });

        $this->info('Done.'.($failed ? " {$failed} trail(s) skipped." : ''));

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
