<?php

namespace App\Http\Requests\Avis;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AvisStoreRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'note' => 'required|integer|between:0,5',
            'description' => 'nullable|string|max:255',
        ];
    }

    /**
     * One review per user and trail (also enforced by a unique index).
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $alreadyReviewed = $this->route('trail')->avis()
                    ->where('user_id', $this->user()->id)
                    ->exists();

                if ($alreadyReviewed) {
                    $validator->errors()->add('trail', 'Vous avez déjà laissé un avis sur ce trail.');
                }
            },
        ];
    }
}
