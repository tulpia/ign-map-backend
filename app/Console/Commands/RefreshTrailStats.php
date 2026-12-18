<?php

namespace App\Console\Commands;

use App\Exceptions\Trail\InvalidGpxException;
use App\Models\Trail;
use App\Services\GpxService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Recompute the GPX-derived stats of every trail from its stored trace.
 *
 * Run it after the precision fix (values saved while latitude/longitude were
 * decimal(8,2) and distance an integer were truncated) and whenever a new GPX
 * stat column is added (D-, altitudes, loop).
 */
class RefreshTrailStats extends Command
{
    /**
     * @var string
     */
    protected $signature = 'trails:refresh-stats';

    /**
     * @var string
     */
    protected $description = 'Recompute the GPX stats (distance, D+, D-, altitudes, loop, start point) of every trail from its GPX file';

    /**
     * Execute the console command.
     */
    public function handle(GpxService $gpxService): int
    {
        $disk = Storage::disk('public');
        $failed = 0;

        Trail::query()->withoutEagerLoads()->lazyById()->each(function (Trail $trail) use ($disk, $gpxService, &$failed) {
            if (! $trail->trace || ! $disk->exists($trail->trace)) {
                $this->warn("Trail #{$trail->id}: trace file missing, skipped.");
                $failed++;

                return;
            }

            try {
                $stats = $gpxService->parse($disk->path($trail->trace));
            } catch (InvalidGpxException) {
                $this->warn("Trail #{$trail->id}: trace could not be parsed, skipped.");
                $failed++;

                return;
            }

            $trail->fillGpxStats($stats)->save();
        });

        $this->info('Done.'.($failed ? " {$failed} trail(s) skipped." : ''));

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
