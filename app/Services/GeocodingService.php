<?php

namespace App\Services;

use App\Support\Departments;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reverse geocoding through the IGN Géoplateforme (data.geopf.fr), no API key.
 *
 * The cadastral parcel index comes first: it returns the town that contains the
 * point, even in the mountains, far from any address. Over a lake or outside
 * the cadastre it finds nothing, and the address index (nearest address) is
 * tried next.
 *
 * Never throws: a timeout, an HTTP error or an empty answer returns null and is
 * logged, so a trail is still saved without its location.
 */
class GeocodingService
{
    /**
     * Find the town and department of a point.
     *
     * @return array{city: string, department: ?string}|null
     */
    public function reverse(float $latitude, float $longitude): ?array
    {
        $parcel = $this->query('parcel', $latitude, $longitude);

        if (! empty($parcel['city'])) {
            return [
                'city' => $parcel['city'],
                'department' => Departments::name($parcel['departmentcode'] ?? null),
            ];
        }

        $address = $this->query('address', $latitude, $longitude);

        if (! empty($address['city'])) {
            return [
                'city' => $address['city'],
                // context is "<code>, <department>, <region>", e.g. "74, Haute-Savoie, Auvergne-Rhône-Alpes".
                'department' => Departments::name(trim(explode(',', (string) ($address['context'] ?? ''))[0])),
            ];
        }

        Log::info('Reverse geocoding found no town.', ['lat' => $latitude, 'lng' => $longitude]);

        return null;
    }

    /**
     * Properties of the first result of one index, or null on failure or no result.
     *
     * @return array<string, mixed>|null
     */
    private function query(string $index, float $latitude, float $longitude): ?array
    {
        try {
            $response = Http::timeout((int) config('services.geoplateforme.timeout'))
                ->acceptJson()
                ->get(config('services.geoplateforme.reverse_url'), [
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'index' => $index,
                    'limit' => 1,
                ])
                ->throw();
        } catch (Throwable $e) {
            Log::warning('Reverse geocoding failed.', ['index' => $index, 'lat' => $latitude, 'lng' => $longitude, 'error' => $e->getMessage()]);

            return null;
        }

        $properties = $response->json('features.0.properties');

        return is_array($properties) ? $properties : null;
    }
}
