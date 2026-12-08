<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'regex:/^01\d{9}$/',
                Rule::unique(User::class, 'phone')->ignore($this->user()->id),
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($this->user()->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'মোবাইল নম্বর দিতে হবে।',
            'phone.regex' => 'মোবাইল নম্বর ০১ দিয়ে শুরু করে ১১ সংখ্যার হতে হবে।',
            'phone.unique' => 'এই মোবাইল নম্বর অন্য অ্যাকাউন্টে ব্যবহৃত হচ্ছে।',
            'email.unique' => 'এই ইমেইল অন্য অ্যাকাউন্টে ব্যবহৃত হচ্ছে।',
        ];
    }
}
