<?php

namespace App\Enums\Trail;

/**
 * Hébergement prévu en fin d'étape de fastpack.
 */
enum FastpackSleepType: string
{
    case REFUGE_GARDE = 'refuge_garde';
    case REFUGE_NON_GARDE = 'refuge_non_garde';
    case GITE = 'gite';
    case BIVOUAC = 'bivouac';
    case AUTRE = 'autre';
}
