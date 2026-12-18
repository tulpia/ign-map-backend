<?php

namespace App\Http\Requests\Avis;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AvisUpdateRequest extends FormRequest
{
    /**
     * Only the author can edit a review.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('avis'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'note' => 'required|integer|between:1,5',
            'description' => 'nullable|string|max:255',
        ];
    }
}
