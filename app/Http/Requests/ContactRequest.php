<?php

namespace App\Http\Requests;

use App\Models\Contact;
use App\Support\Phone;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        $contact = $this->route('contact');

        return $contact instanceof Contact
            ? $this->user()->can('update', $contact)
            : $this->user()->can('create', Contact::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'relation_type_id' => [
                'nullable', 'integer',
                Rule::exists('relation_types', 'id')->where(fn (Builder $q) => $q->where('user_id', $userId)->orWhereNull('user_id')),
            ],
            'phone' => ['nullable', 'regex:/^01\d{9}$/'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'নাম', 'relation_type_id' => 'সম্পর্ক', 'phone' => 'মোবাইল নম্বর', 'note' => 'নোট'];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'মোবাইল নম্বর ০১ দিয়ে শুরু করে ১১ সংখ্যার হতে হবে।'];
    }
}
