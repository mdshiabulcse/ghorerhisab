<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminMailSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    public function rules(): array
    {
        return [
            'mailer' => ['required', Rule::in(['smtp', 'log', 'array', 'sendmail'])],
            'host' => ['nullable', 'string', 'max:120'],
            'port' => ['nullable', 'integer', 'between:1,65535'],
            'username' => ['nullable', 'string', 'max:120'],
            'password' => ['nullable', 'string', 'max:255'],
            'scheme' => ['nullable', 'string', Rule::in(['smtp', 'smtps'])],
            'from_address' => ['required', 'email', 'max:120'],
            'from_name' => ['required', 'string', 'max:120'],
        ];
    }
}
