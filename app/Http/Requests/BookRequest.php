<?php

namespace App\Http\Requests;

use App\Models\Book;
use App\Support\Bn;
use Illuminate\Foundation\Http\FormRequest;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        $book = $this->route('book');

        return $book instanceof Book
            ? $this->user()->can('update', $book)
            : $this->user()->can('create', Book::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('opening_balance')) {
            $this->merge(['opening_balance' => str_replace([',', ' ', '৳'], '', Bn::toEnglishDigits((string) $this->input('opening_balance')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'opening_balance' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'খাতার নাম', 'opening_balance' => 'শুরুর ক্যাশ'];
    }
}
