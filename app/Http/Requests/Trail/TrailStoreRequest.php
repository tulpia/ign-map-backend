<?php

namespace App\Http\Requests\Trail;

use App\Http\Requests\Trail\Concerns\TrailRunningRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TrailStoreRequest extends FormRequest
{
    use TrailRunningRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            ...$this->trailRunningRules(),
            'title' => 'required|unique:trails|max:255',
            'description' => 'required',
            'trace' => ['required', 'file', 'mimes:gpx,xml'],
            'images' => 'nullable|array|min:1|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5000',
        ];
    }
}
