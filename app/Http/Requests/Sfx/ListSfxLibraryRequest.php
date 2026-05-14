<?php

namespace App\Http\Requests\Sfx;

use Illuminate\Foundation\Http\FormRequest;

class ListSfxLibraryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:500'],
            'category' => ['nullable', 'string', 'max:255'],
            'mood' => ['nullable', 'string', 'max:255'],
            'audio_type' => ['nullable', 'string', 'max:255'],
            'search_mode' => ['nullable', 'string', 'in:text,semantic,hybrid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
