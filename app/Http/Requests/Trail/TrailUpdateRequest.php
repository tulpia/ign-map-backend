<?php

namespace App\Http\Requests\Trail;

use App\Http\Requests\Trail\Concerns\TrailRunningRules;
use App\Models\Trail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TrailUpdateRequest extends FormRequest
{
    use TrailRunningRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $trail = Trail::find($this->route('trail'));

        return $trail && $this->user()->can('update', $trail);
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
            // @todo : check si le titre existe déjà ?
//            'title' => 'required|unique:trails|max:255',
            'description' => 'required',
            'trace' => ['required', 'file', 'mimes:gpx,xml'],
            'images' => 'nullable|array|min:1|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5000',
        ];
    }
}
