<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Services\BookService;
use App\Support\Bn;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Used for both create and update of a Cash In / Cash Out / Transfer entry. */
class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction
            ? $this->user()->can('update', $transaction)
            : $this->user()->can('create', Transaction::class);
    }

    protected function prepareForValidation(): void
    {
        $amount = str_replace([',', ' ', '৳'], '', Bn::toEnglishDigits((string) $this->input('amount')));

        $this->merge(['amount' => $amount]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;
        $bookId = $this->route('transaction')?->book_id ?? app(BookService::class)->current($this->user())->id;
        $ownOrSystem = fn (Builder $q) => $q->where('user_id', $userId)->orWhereNull('user_id');

        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)->where('book_id', $bookId)],
            'to_account_id' => ['nullable', 'integer', 'different:account_id', Rule::exists('accounts', 'id')->where('user_id', $userId)->where('book_id', $bookId)],
            'contact_id' => ['nullable', 'integer', Rule::exists('contacts', 'id')->where('user_id', $userId)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where($ownOrSystem)],
            'purpose_id' => ['nullable', 'integer', Rule::exists('purposes', 'id')->where($ownOrSystem)],
            'txn_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'another' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'খাত',
            'amount' => 'টাকার পরিমাণ',
            'account_id' => 'ওয়ালেট',
            'to_account_id' => 'যে ওয়ালেটে যাবে',
            'contact_id' => 'মানুষ',
            'category_id' => 'খাত',
            'purpose_id' => 'কারণ',
            'txn_at' => 'তারিখ ও সময়',
            'note' => 'নোট',
            'attachment' => 'রসিদ বা ছবি',
        ];
    }

    public function messages(): array
    {
        return [
            'to_account_id.different' => 'একই ওয়ালেটে ট্রান্সফার করা যায় না।',
        ];
    }
}
