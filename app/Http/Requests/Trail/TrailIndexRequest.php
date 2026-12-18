<?php

namespace App\Http\Requests\Trail;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the map bounding box of GET /trails. Filters, sorts and includes
 * are validated by spatie/laravel-query-builder (400 on unknown names).
 * Also validates per_page (1 to 100, 12 by default).
 */
class TrailIndexRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The four bounds come together or not at all.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $bounds = 'lat_min,lat_max,lng_min,lng_max';

        return [
            'lat_min' => ["required_with:{$bounds}", 'numeric', 'between:-90,90', 'lte:lat_max'],
            'lat_max' => ["required_with:{$bounds}", 'numeric', 'between:-90,90'],
            'lng_min' => ["required_with:{$bounds}", 'numeric', 'between:-180,180', 'lte:lng_max'],
            'lng_max' => ["required_with:{$bounds}", 'numeric', 'between:-180,180'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }
}
