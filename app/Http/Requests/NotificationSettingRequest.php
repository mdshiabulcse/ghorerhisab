<?php

namespace App\Http\Requests;

use App\Enums\NotificationEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'key' => ['required', Rule::enum(NotificationEvent::class)],
            'channel' => ['required', Rule::in(['in_app', 'email'])],
            'enabled' => ['required', 'boolean'],
        ];
    }

    public function event(): NotificationEvent
    {
        return NotificationEvent::from($this->validated('key'));
    }
}
