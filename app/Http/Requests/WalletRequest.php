<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use App\Models\Account;
use App\Support\Bn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WalletRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('account');

        return $account instanceof Account
            ? $this->user()->can('update', $account)
            : $this->user()->can('create', Account::class);
    }

    protected function prepareForValidation(): void
    {
        foreach (['opening_balance', 'credit_limit'] as $field) {
            if ($this->filled($field)) {
                $this->merge([$field => str_replace([',', ' ', '৳'], '', Bn::toEnglishDigits((string) $this->input($field)))]);
            }
        }

        foreach (['card_last4', 'statement_day', 'due_day'] as $field) {
            if ($this->filled($field)) {
                $this->merge([$field => trim(Bn::toEnglishDigits((string) $this->input($field)))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(AccountType::class)],
            'opening_balance' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'credit_limit' => ['nullable', 'required_if:type,credit_card', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'is_active' => ['nullable', 'boolean'],
            'card_issuer' => ['nullable', 'string', 'max:100'],
            'card_last4' => ['nullable', 'digits:4'],
            'statement_day' => ['nullable', 'integer', 'between:1,31'],
            'due_day' => ['nullable', 'integer', 'between:1,31'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'ওয়ালেটের নাম',
            'type' => 'ধরন',
            'opening_balance' => 'শুরুর ব্যালেন্স',
            'credit_limit' => 'কার্ডের লিমিট',
            'card_issuer' => 'ব্যাংকের নাম',
            'card_last4' => 'কার্ডের শেষ ৪ সংখ্যা',
            'statement_day' => 'স্টেটমেন্টের দিন',
            'due_day' => 'বিল দেওয়ার শেষ দিন',
        ];
    }

    public function messages(): array
    {
        return [
            'credit_limit.required_if' => 'ক্রেডিট কার্ডের লিমিট লিখুন।',
            'card_last4.digits' => 'শুধু কার্ডের শেষ ৪টি সংখ্যা লিখুন।',
        ];
    }
}
