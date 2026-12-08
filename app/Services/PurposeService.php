<?php

namespace App\Services;

use App\Models\Purpose;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PurposeService
{
    /**
     * @return list<array{id: int, name: string, is_system: bool, can_edit: bool}>
     */
    public function list(User $user): array
    {
        return Purpose::ownedBy($user)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Purpose $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'is_system' => $p->user_id === null,
                'can_edit' => $p->user_id !== null && (int) $p->user_id === (int) $user->id,
            ])
            ->all();
    }

    public function create(User $user, string $name): Purpose
    {
        $name = $this->clean($name);
        $this->assertUnique($user, $name);

        $max = (int) Purpose::ownedBy($user)->max('sort_order');

        return Purpose::create([
            'user_id' => $user->id,
            'name' => $name,
            'sort_order' => $max + 1,
        ]);
    }

    public function update(Purpose $purpose, string $name): Purpose
    {
        $this->assertOwned($purpose);
        $name = $this->clean($name);
        $this->assertUnique($purpose->user, $name, $purpose->id);

        $purpose->update(['name' => $name]);

        return $purpose;
    }

    public function delete(Purpose $purpose): void
    {
        $this->assertOwned($purpose);

        if (Transaction::query()->where('purpose_id', $purpose->id)->exists()) {
            throw ValidationException::withMessages([
                'purpose' => 'এই কারণে লেনদেন আছে, তাই মুছে ফেলা যাবে না।',
            ]);
        }

        $purpose->delete();
    }

    private function assertOwned(Purpose $purpose): void
    {
        if ($purpose->isSystemRow()) {
            throw ValidationException::withMessages(['purpose' => 'সিস্টেমের কারণ বদলানো যায় না।']);
        }
    }

    private function assertUnique(User $user, string $name, ?int $ignoreId = null): void
    {
        $exists = Purpose::ownedBy($user)
            ->where('name', $name)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['name' => 'এই নামে কারণ ইতিমধ্যে আছে।']);
        }
    }

    private function clean(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'কারণের নাম লিখুন।']);
        }

        return $name;
    }
}
