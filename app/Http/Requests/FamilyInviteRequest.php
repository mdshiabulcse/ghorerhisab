<?php

namespace App\Http\Requests;

use App\Models\Connection;
use App\Support\Bn;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FamilyInviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Connection::class);
    }

    protected function prepareForValidation(): void
    {
        $identifier = trim(Bn::toEnglishDigits((string) $this->input('identifier', '')));

        $this->merge([
            'identifier' => $identifier,
            'nickname' => filled($this->input('nickname')) ? trim((string) $this->input('nickname')) : null,
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'identifier' => ['required', 'string', 'max:120'],
            'relation_type_id' => [
                'required',
                'integer',
                Rule::exists('relation_types', 'id')->where(
                    fn (Builder $q) => $q->where('user_id', $userId)->orWhereNull('user_id')
                ),
            ],
            'nickname' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function attributes(): array
    {
        return [
            'identifier' => 'ফোন বা ইমেইল',
            'relation_type_id' => 'সম্পর্ক',
            'nickname' => 'ডাকনাম',
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'ফোন নম্বর বা ইমেইল লিখুন।',
        ];
    }
}
