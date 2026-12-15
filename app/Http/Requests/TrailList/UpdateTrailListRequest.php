<?php

namespace App\Http\Requests\TrailList;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTrailListRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:30',
            'trails' => 'sometimes|array',
            'trails.*' => 'integer|exists:trails,id',
        ];
    }
}
