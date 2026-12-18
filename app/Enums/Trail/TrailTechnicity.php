<?php

namespace App\Enums\Trail;

/**
 * Technicité du terrain, de roulant (1) à très technique (4).
 * Remplace l'ancienne "difficulté" : l'effort se lit dans la distance et le D+.
 */
enum TrailTechnicity: int
{
    case ROULANT = 1;
    case PEU_TECHNIQUE = 2;
    case TECHNIQUE = 3;
    case TRES_TECHNIQUE = 4;

    /**
     * Correspondance avec les anciennes valeurs de difficulté (migration).
     */
    public static function fromLegacyDifficulty(?string $difficulty): self
    {
        return match ($difficulty) {
            'easy' => self::ROULANT,
            'hard' => self::TECHNIQUE,
            'expert', 'impossible' => self::TRES_TECHNIQUE,
            default => self::PEU_TECHNIQUE, // moderate, medium, null
        };
    }
}
