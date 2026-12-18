<?php

namespace App\Actions\Trail;

use App\Models\Trail;
use App\Services\GeocodingService;
use App\Services\GpxService;
use Closure;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Base class for Trail actions to share file and GPX processing logic.
 *
 * Files are not transactional, so writes are tracked: new files are removed if
 * the database transaction fails, and replaced files are removed only once it
 * has committed. A failed update therefore never leaves the trail pointing at a
 * deleted file, and never leaves orphaned uploads behind.
 */
abstract class BaseTrailAction
{
    /** @var list<string> Files written during the current execution */
    private array $storedPaths = [];

    /** @var list<string> Files to delete once the transaction has committed */
    private array $obsoletePaths = [];

    public function __construct(
        protected GpxService $gpxService,
        protected GeocodingService $geocodingService
    ) {}

    /**
     * Run the callback in a transaction, then reconcile the files on disk.
     *
     * @param  Closure(): Trail  $callback
     *
     * @throws Throwable Re-thrown after the new files are removed
     */
    protected function transaction(Closure $callback): Trail
    {
        $this->storedPaths = [];
        $this->obsoletePaths = [];

        try {
            $trail = DB::transaction($callback);
        } catch (Throwable $e) {
            $this->disk()->delete($this->storedPaths);

            throw $e;
        }

        $this->disk()->delete($this->obsoletePaths);

        return $trail;
    }

    /**
     * Handle GPX trace upload, parsing, and stat extraction.
     *
     *
     * @throws \App\Exceptions\Trail\InvalidGpxException
     */
    protected function handleTrace(Trail $trail, ?UploadedFile $traceFile): void
    {
        if (! $traceFile) {
            return;
        }

        // Parse first: an invalid file must not replace anything.
        $stats = $this->gpxService->parse($traceFile);

        if ($trail->exists && $trail->getOriginal('trace')) {
            $this->obsoletePaths[] = $trail->getOriginal('trace');
        }

        $trail->fillGpxStats($stats);

        $trail->trace = $this->store($traceFile, 'traces');
    }

    /**
     * Store the town and department of the trail's start point.
     *
     * Call it after the transaction: it is an HTTP call, and a slow or failed
     * one must neither hold the transaction open nor roll the trail back. On
     * failure the location is cleared, since it may describe an older trace.
     */
    protected function locate(Trail $trail): void
    {
        $location = $this->geocodingService->reverse($trail->latitude, $trail->longitude);

        $trail->update([
            'city' => $location['city'] ?? null,
            'department' => $location['department'] ?? null,
        ]);
    }

    /**
     * Handle multiple image uploads.
     *
     * @param  array<int, UploadedFile>|null  $images
     * @param  bool  $deleteExisting  Replace the trail's current images
     */
    protected function handleImages(Trail $trail, ?array $images, bool $deleteExisting = false): void
    {
        if ($deleteExisting) {
            foreach ($trail->images()->get() as $image) {
                $this->obsoletePaths[] = $image->path;
                $image->delete();
            }
        }

        foreach ($images ?? [] as $image) {
            if ($image instanceof UploadedFile) {
                $trail->images()->create(['path' => $this->store($image, 'traces/images')]);
            }
        }
    }

    /**
     * Store an upload on the public disk and remember it for rollback.
     *
     * @return string The stored path
     */
    private function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'public');
        $this->storedPaths[] = $path;

        return $path;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('public');
    }
}
