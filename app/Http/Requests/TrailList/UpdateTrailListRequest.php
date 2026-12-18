<?php

namespace App\Http\Requests\TrailList;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTrailListRequest extends FormRequest
{
    /**
     * Only the owner can change a list.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('trailList'));
    }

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
