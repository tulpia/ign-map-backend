<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catalogue de gels de référence pour le calculateur de glucides.
 * Valeurs relevées le 16/12/2026 sur les fiches produit (source_url) : à revérifier,
 * les recettes changent. null = valeur non publiée par la source.
 *
 * Idempotent (upsert sur brand + name) : relancer le seeder met les valeurs à jour.
 */
class GelSeeder extends Seeder
{
    public function run(): void
    {
        $checked = '2026-12-16';
        $now = now();
        $gels = [
            ['Maurten', 'Gel 100', 25, null, 0, 40, null, 'https://www.maurten.com/discover-the-gels'],
            ['Maurten', 'Gel 100 CAF 100', 25, null, 100, 40, null, 'https://www.maurten.com/discover-the-gels'],
            ['Maurten', 'Gel 160', 40, null, 0, 65, null, 'https://www.maurten.com/products/gel-160'],
            ['Naak', 'Ultra Energy sirop d\'érable salé', 27, 187, 0, 57, null, 'https://www.i-run.fr/dietetique/Gels_c1079/Naak_m442/Naak-Gel-Ultra-Energy-sirop-d-erable-sale_Naak_fiche_140834.html'],
            ['Naak', 'Ultra Energy chocolat caféine', 27, null, 35, 57, null, 'https://www.alltricks.fr/F-11928-nutrition/P-2811965-gel_energetique_naak_ultra_energy_chocolat___57g'],
            ['Overstims', 'Energix', 26, 45, 0, 34, null, 'https://www.i-run.fr/dietetique/Gels_c1079/OVERSTIMS_m287/OVERSTIMS-Gel-Energix_OVERSTIMS_fiche_137361.html'],
            ['Overstims', 'Ultra', 30, 100, 0, 48, null, 'https://www.i-run.fr/dietetique/Gels_c1079/OVERSTIMS_m287/OVERSTIMS-Gel-Ultra_OVERSTIMS_fiche_148278.html'],
            ['SiS', 'Beta Fuel', 40, null, 0, null, 60, 'https://www.marathonsports.com/products/sis-beta-fuel-gel'],
            ['SiS', 'GO Isotonic', 22, null, 0, null, 60, 'https://www.sigmasports.com/products/go-isotonic-gel-17u32'],
        ];

        DB::table('gels')->upsert(array_map(fn (array $g) => [
            'brand' => $g[0],
            'name' => $g[1],
            'carbs_g' => $g[2],
            'sodium_mg' => $g[3],
            'caffeine_mg' => $g[4],
            'weight_g' => $g[5],
            'volume_ml' => $g[6],
            'source_url' => $g[7],
            'checked_at' => $checked,
            'created_at' => $now,
            'updated_at' => $now,
        ], $gels), ['brand', 'name'], [
            'carbs_g', 'sodium_mg', 'caffeine_mg', 'weight_g', 'volume_ml', 'source_url', 'checked_at', 'updated_at',
        ]);
    }
}
