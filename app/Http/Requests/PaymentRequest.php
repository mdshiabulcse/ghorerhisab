<?php

namespace App\Http\Requests;

use App\Services\BookService;
use App\Support\Bn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Loan installment / repayment and credit card bill payment. */
class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('loan') ?? $this->route('account');

        return $target !== null && $this->user()->can('update', $target);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['amount' => str_replace([',', ' ', '৳'], '', Bn::toEnglishDigits((string) $this->input('amount')))]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;
        $bookId = ($this->route('loan') ?? $this->route('account'))?->book_id ?? app(BookService::class)->current($this->user())->id;

        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)->where('book_id', $bookId)],
            'txn_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'টাকার পরিমাণ',
            'account_id' => 'ওয়ালেট',
            'txn_at' => 'তারিখ ও সময়',
            'note' => 'নোট',
        ];
    }
}
