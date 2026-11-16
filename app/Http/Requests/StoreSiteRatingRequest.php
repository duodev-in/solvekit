<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSiteRatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'tool_path' => ['nullable', 'string', 'max:255', 'regex:#^/[A-Za-z0-9/_\-.]*$#'],
            'calculators_used' => ['nullable', 'integer', 'between:0,1000'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }
}
