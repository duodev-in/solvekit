<?php

namespace App\Http\Requests;

use App\Models\FeatureRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The same limits as DD Management's POST /feedback (type feature), so a saved request is always accepted there.
 */
class StoreFeatureRequestRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'use_case' => ['nullable', 'string', 'max:5000'],
            'importance' => ['required', Rule::in(array_keys(FeatureRequest::IMPORTANCE))],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'calculator or feature',
            'use_case' => 'what you would use it for',
        ];
    }
}
