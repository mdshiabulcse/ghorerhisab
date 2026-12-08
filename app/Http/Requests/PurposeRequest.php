<?php

namespace App\Http\Requests;

use App\Models\Purpose;
use Illuminate\Foundation\Http\FormRequest;

class PurposeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $purpose = $this->route('purpose');

        return $purpose instanceof Purpose
            ? $this->user()->can('update', $purpose)
            : $this->user()->can('create', Purpose::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'কারণের নাম'];
    }
}
