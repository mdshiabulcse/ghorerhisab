<?php

namespace App\Http\Requests;

use App\Models\Connection;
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
        $linked = $this->input('linked_user_id');

        $this->merge([
            'phone' => Phone::normalize($this->input('phone')),
            'linked_user_id' => $linked === '' || $linked === null ? null : (int) $linked,
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;
        $acceptedIds = Connection::query()
            ->accepted()
            ->forUser($this->user())
            ->get()
            ->map(fn (Connection $c) => $c->otherUser($this->user())->id)
            ->all();

        return [
            'name' => ['required', 'string', 'max:100'],
            'relation_type_id' => [
                'nullable', 'integer',
                Rule::exists('relation_types', 'id')->where(fn (Builder $q) => $q->where('user_id', $userId)->orWhereNull('user_id')),
            ],
            'phone' => ['nullable', 'regex:/^01\d{9}$/'],
            'note' => ['nullable', 'string', 'max:255'],
            'linked_user_id' => ['nullable', 'integer', Rule::in($acceptedIds)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'নাম',
            'relation_type_id' => 'সম্পর্ক',
            'phone' => 'মোবাইল নম্বর',
            'note' => 'নোট',
            'linked_user_id' => 'অ্যাপ অ্যাকাউন্ট',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'মোবাইল নম্বর ০১ দিয়ে শুরু করে ১১ সংখ্যার হতে হবে।',
            'linked_user_id.in' => 'শুধু গ্রহণ করা পরিবার/বন্ধু অ্যাকাউন্ট বেছে নিতে পারবেন।',
        ];
    }
}
