<?php

namespace App\Http\Requests;

use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StatementRequest extends FormRequest
{
    public const PERIODS = ['today', 'week', 'month', 'custom'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'period' => ['nullable', Rule::in(self::PERIODS)],
            'from' => ['nullable', 'required_if:period,custom', 'date'],
            'to' => ['nullable', 'required_if:period,custom', 'date', 'after_or_equal:from'],
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)],
            'contact_id' => ['nullable', 'integer', Rule::exists('contacts', 'id')->where('user_id', $userId)],
        ];
    }

    public function attributes(): array
    {
        return ['from' => 'শুরুর তারিখ', 'to' => 'শেষের তারিখ'];
    }

    public function period(): string
    {
        return $this->validated('period') ?? 'month';
    }

    /**
     * Weeks start on Saturday, as is usual in Bangladesh. Periods end today.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    public function range(): array
    {
        $now = now();

        return match ($this->period()) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'week' => [$now->copy()->startOfWeek(CarbonInterface::SATURDAY), $now->copy()->endOfDay()],
            'custom' => [Carbon::parse($this->validated('from'))->startOfDay(), Carbon::parse($this->validated('to'))->endOfDay()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
        };
    }

    /** @return array{account_id: ?int, contact_id: ?int} */
    public function filters(): array
    {
        return [
            'account_id' => $this->validated('account_id') ? (int) $this->validated('account_id') : null,
            'contact_id' => $this->validated('contact_id') ? (int) $this->validated('contact_id') : null,
        ];
    }
}
