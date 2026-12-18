<?php

namespace App\Http\Requests\Trail\Concerns;

use App\Enums\Trail\AidStationType;
use App\Enums\Trail\FastpackSleepType;
use App\Enums\Trail\TrailTechnicity;
use Illuminate\Validation\Rule;

/**
 * Règles communes création / modification : technicité, course, fastpack.
 * Les booléens arrivent en multipart : envoyer "1" / "0".
 */
trait TrailRunningRules
{
    protected function trailRunningRules(): array
    {
        return [
            'technicity' => ['required', Rule::enum(TrailTechnicity::class)],
            'time_to_complete' => ['nullable', 'integer', 'min:1'],

            'is_race' => ['sometimes', 'boolean'],
            'race_start_at' => ['nullable', 'required_if_accepted:is_race', 'date'],
            'race_end_at' => ['nullable', 'date', 'after_or_equal:race_start_at'],
            'race_url' => ['nullable', 'url', 'max:255'],
            'race_cutoffs' => ['nullable', 'array'],
            'race_cutoffs.*.km' => ['required', 'numeric', 'min:0'],
            'race_cutoffs.*.name' => ['required', 'string', 'max:255'],
            'race_cutoffs.*.time' => ['required', 'date'],
            'race_aid_stations' => ['nullable', 'array'],
            'race_aid_stations.*.km' => ['required', 'numeric', 'min:0'],
            'race_aid_stations.*.name' => ['required', 'string', 'max:255'],
            'race_aid_stations.*.type' => ['required', Rule::enum(AidStationType::class)],

            'is_fastpack' => ['sometimes', 'boolean'],
            'stages' => ['nullable', 'required_if_accepted:is_fastpack', 'array', 'min:2'],
            'stages.*.name' => ['required', 'string', 'max:255'],
            'stages.*.end_km' => ['required', 'numeric', 'min:0'],
            'stages.*.sleep_type' => ['nullable', Rule::enum(FastpackSleepType::class)],
        ];
    }

    /**
     * Vide les champs course / fastpack quand le flag est désactivé.
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);

        if ($key !== null || !is_array($data)) {
            return $data;
        }

        if (array_key_exists('is_race', $data) && !$data['is_race']) {
            foreach (['race_start_at', 'race_end_at', 'race_url', 'race_cutoffs', 'race_aid_stations'] as $field) {
                $data[$field] = null;
            }
        }

        if (array_key_exists('is_fastpack', $data) && !$data['is_fastpack']) {
            $data['stages'] = null;
        }

        // Le multipart envoie des chaînes : on remet les km en nombres dans le JSON
        foreach (['stages' => 'end_km', 'race_cutoffs' => 'km', 'race_aid_stations' => 'km'] as $field => $km) {
            if (!empty($data[$field]) && is_array($data[$field])) {
                $data[$field] = array_values(array_map(function (array $item) use ($km) {
                    $item[$km] = (float) $item[$km];

                    return $item;
                }, $data[$field]));
            }
        }

        foreach (['is_race', 'is_fastpack'] as $flag) {
            if (array_key_exists($flag, $data)) {
                $data[$flag] = filter_var($data[$flag], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $data;
    }
}
