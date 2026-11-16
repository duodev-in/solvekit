<?php

namespace App\Http\Requests;

use App\Models\BugReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The same limits as DD Management's POST /feedback (type bug), so a saved report is always accepted there.
 */
class StoreBugReportRequest extends FormRequest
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
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'steps' => ['required', 'string', 'max:5000'],
            'expected_result' => ['nullable', 'string', 'max:5000'],
            'actual_result' => ['nullable', 'string', 'max:5000'],
            'severity' => ['required', Rule::in(array_keys(BugReport::SEVERITIES))],
            'page_url' => ['nullable', 'url:http,https', 'max:2048'],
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
            'subject' => 'summary',
            'description' => 'what happened',
            'steps' => 'steps to reproduce',
            'page_url' => 'page address',
        ];
    }
}
