<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CandidateUpdateRequest extends FormRequest
{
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:2048'],
            'chairman' => ['required', 'string', 'max:255'],
            'vice_chairman' => ['required', 'string', 'max:255'],
            'vision' => ['required', 'string'],
            'mission' => ['required', 'string'],
            'sort_order' => ['required', 'integer', 'min:1'],
        ];
    }
}
