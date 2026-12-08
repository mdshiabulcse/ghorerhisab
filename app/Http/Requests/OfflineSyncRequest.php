<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Services\BookService;
use App\Support\Bn;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OfflineSyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $entries = collect($this->input('entries', []))->map(function ($entry) {
            if (isset($entry['amount'])) {
                $entry['amount'] = str_replace([',', ' ', '৳'], '', Bn::toEnglishDigits((string) $entry['amount']));
            }

            return $entry;
        })->all();

        $this->merge(['entries' => $entries]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;
        $bookId = app(BookService::class)->current($this->user())->id;
        $ownOrSystem = fn (Builder $q) => $q->where('user_id', $userId)->orWhereNull('user_id');

        return [
            'entries' => ['required', 'array', 'max:100'],
            'entries.*.client_uuid' => ['required', 'uuid'],
            'entries.*.type' => ['required', Rule::enum(TransactionType::class)],
            'entries.*.amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'entries.*.account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)->where('book_id', $bookId)],
            'entries.*.to_account_id' => ['nullable', 'integer', 'different:entries.*.account_id', Rule::exists('accounts', 'id')->where('user_id', $userId)->where('book_id', $bookId)],
            'entries.*.contact_id' => ['nullable', 'integer', Rule::exists('contacts', 'id')->where('user_id', $userId)],
            'entries.*.category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where($ownOrSystem)],
            'entries.*.purpose_id' => ['nullable', 'integer', Rule::exists('purposes', 'id')->where($ownOrSystem)],
            'entries.*.txn_at' => ['required', 'date'],
            'entries.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
