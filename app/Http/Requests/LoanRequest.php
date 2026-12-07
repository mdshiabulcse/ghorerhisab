<?php

namespace App\Http\Requests;

use App\Enums\LoanKind;
use App\Models\Loan;
use App\Services\BookService;
use App\Support\Bn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $loan = $this->route('loan');

        return $loan instanceof Loan
            ? $this->user()->can('update', $loan)
            : $this->user()->can('create', Loan::class);
    }

    protected function prepareForValidation(): void
    {
        $clean = [];
        foreach (['principal', 'interest_rate', 'installment_amount', 'installments_total', 'opening_paid_count', 'opening_paid_amount'] as $field) {
            if ($this->filled($field)) {
                $clean[$field] = str_replace([',', ' ', '৳', '%'], '', Bn::toEnglishDigits((string) $this->input($field)));
            }
        }

        $this->merge($clean);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;
        $editing = $this->route('loan') instanceof Loan;
        $bookId = $this->route('loan')?->book_id ?? app(BookService::class)->current($this->user())->id;

        return [
            'kind' => [$editing ? 'nullable' : 'required', Rule::enum(LoanKind::class)],
            'title' => ['nullable', 'string', 'max:100'],
            'institution' => ['nullable', 'string', 'max:100'],
            'contact_id' => ['nullable', 'integer', Rule::exists('contacts', 'id')->where('user_id', $userId)],
            'principal' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'interest_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'installment_amount' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'installments_total' => ['nullable', 'integer', 'min:1', 'max:600'],
            'start_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'opening_paid_count' => ['nullable', 'integer', 'min:0', 'max:600'],
            'opening_paid_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'note' => ['nullable', 'string', 'max:255'],
            'closed' => ['nullable', 'boolean'],
            'account_id' => [$editing ? 'prohibited' : 'nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)->where('book_id', $bookId)],
        ];
    }

    public function attributes(): array
    {
        return [
            'kind' => 'ধরন',
            'title' => 'নাম',
            'institution' => 'ব্যাংক / প্রতিষ্ঠান',
            'contact_id' => 'মানুষ',
            'principal' => 'টাকার পরিমাণ',
            'interest_rate' => 'সুদের হার',
            'installment_amount' => 'মাসিক কিস্তি',
            'installments_total' => 'মোট কিস্তি',
            'start_date' => 'তারিখ',
            'due_date' => 'ফেরতের তারিখ',
            'opening_paid_count' => 'আগে দেওয়া কিস্তি',
            'opening_paid_amount' => 'আগে দেওয়া টাকা',
            'account_id' => 'ওয়ালেট',
        ];
    }
}
