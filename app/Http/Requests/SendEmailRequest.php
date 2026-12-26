<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $hasTemplate = filled($this->input('template'));

        return [
            'to' => ['required', 'string', 'email', 'max:254'],
            'to_name' => ['nullable', 'string', 'max:255'],
            'reply_to' => ['nullable', 'string', 'email', 'max:254'],
            'template' => ['nullable', 'string', 'max:100'],
            'subject' => [
                Rule::requiredIf(! $hasTemplate),
                'nullable',
                'string',
                'max:998',
            ],
            'html' => [
                Rule::requiredIf(! $hasTemplate && ! filled($this->input('text'))),
                'nullable',
                'string',
                'max:1000000',
            ],
            'text' => [
                Rule::requiredIf(! $hasTemplate && ! filled($this->input('html'))),
                'nullable',
                'string',
                'max:1000000',
            ],
            'variables' => ['nullable', 'array'],
            'variables.*' => ['nullable', 'scalar'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
