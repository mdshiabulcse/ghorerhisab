<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FamilyRespondRequest extends FormRequest
{
    public function authorize(): bool
    {
        $connection = $this->route('connection');

        return $connection && $this->user()->can('update', $connection);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'relation_type_id' => [
                'required',
                'integer',
                Rule::exists('relation_types', 'id')->where(
                    fn (Builder $q) => $q->where('user_id', $userId)->orWhereNull('user_id')
                ),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['relation_type_id' => 'সম্পর্ক'];
    }
}
