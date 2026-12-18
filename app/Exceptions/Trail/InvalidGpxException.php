<?php

namespace App\Exceptions\Trail;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Thrown when an uploaded GPX file cannot be turned into trail statistics.
 * Rendered as a 422 on the `trace` field, like a validation error.
 */
class InvalidGpxException extends RuntimeException
{
    /**
     * Render the exception as a validation error on the trace field.
     */
    public function render(): JsonResponse
    {
        $message = 'Le fichier GPX ne contient aucun tracé exploitable.';

        return response()->json([
            'message' => $message,
            'errors' => ['trace' => [$message]],
        ], 422);
    }
}
