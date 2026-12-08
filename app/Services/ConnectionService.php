<?php

namespace App\Services;

use App\Enums\ConnectionStatus;
use App\Models\Connection;
use App\Models\Contact;
use App\Models\RelationType;
use App\Models\User;
use App\Support\Bn;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConnectionService
{
    /**
     * Invite an existing app user by phone or email. Never changes their User.name.
     *
     * @param  array{identifier: string, relation_type_id: int, nickname?: ?string}  $data
     */
    public function invite(User $requester, array $data): Connection
    {
        $other = $this->findUserByPhoneOrEmail($data['identifier']);

        if (! $other) {
            throw ValidationException::withMessages([
                'identifier' => 'এই ফোন/ইমেইলে কোনো অ্যাপ অ্যাকাউন্ট নেই।',
            ]);
        }

        if ((int) $other->id === (int) $requester->id) {
            throw ValidationException::withMessages([
                'identifier' => 'নিজের অ্যাকাউন্ট যোগ করা যাবে না।',
            ]);
        }

        $relation = $this->relationForUser($requester, (int) $data['relation_type_id']);
        [$low, $high] = Connection::pairIds($requester->id, $other->id);

        $existing = Connection::query()->where('user_low_id', $low)->where('user_high_id', $high)->first();

        if ($existing) {
            return match ($existing->status) {
                ConnectionStatus::Accepted => throw ValidationException::withMessages([
                    'identifier' => 'এই অ্যাকাউন্ট ইতিমধ্যে আপনার পরিবার/বন্ধু তালিকায় আছে।',
                ]),
                ConnectionStatus::Pending => throw ValidationException::withMessages([
                    'identifier' => (int) $existing->requester_id === (int) $requester->id
                        ? 'রিকোয়েস্ট ইতিমধ্যে পাঠানো আছে। অপেক্ষা করুন।'
                        : 'তারা আপনাকে রিকোয়েস্ট পাঠিয়েছে — গ্রহণ করুন।',
                ]),
                ConnectionStatus::Blocked => throw ValidationException::withMessages([
                    'identifier' => 'এই সংযোগ ব্লক করা আছে।',
                ]),
                ConnectionStatus::Declined => $this->reinvite($existing, $requester, $other, $relation),
            };
        }

        return DB::transaction(function () use ($requester, $other, $relation, $low, $high, $data) {
            $connection = Connection::create([
                'requester_id' => $requester->id,
                'addressee_id' => $other->id,
                'user_low_id' => $low,
                'user_high_id' => $high,
                'requester_relation_id' => $relation->id,
                'addressee_relation_id' => null,
                'status' => ConnectionStatus::Pending,
            ]);

            $this->ensureLocalContact(
                $requester,
                $other,
                $relation,
                $connection,
                $data['nickname'] ?? null,
            );

            return $connection;
        });
    }

    public function accept(Connection $connection, User $user, int $relationTypeId): Connection
    {
        if ((int) $connection->addressee_id !== (int) $user->id) {
            throw ValidationException::withMessages(['connection' => 'শুধু প্রাপক গ্রহণ করতে পারেন।']);
        }

        if ($connection->status !== ConnectionStatus::Pending) {
            throw ValidationException::withMessages(['connection' => 'এই রিকোয়েস্ট আর অপেক্ষমাণ নেই।']);
        }

        $relation = $this->relationForUser($user, $relationTypeId);
        $other = $connection->otherUser($user);

        return DB::transaction(function () use ($connection, $user, $other, $relation) {
            $connection->update([
                'status' => ConnectionStatus::Accepted,
                'addressee_relation_id' => $relation->id,
                'responded_at' => now(),
                'blocked_by' => null,
            ]);

            $this->ensureLocalContact($user, $other, $relation, $connection, $relation->name);
            $this->linkExistingContacts($connection);

            return $connection->fresh();
        });
    }

    public function decline(Connection $connection, User $user): Connection
    {
        if ((int) $connection->addressee_id !== (int) $user->id) {
            throw ValidationException::withMessages(['connection' => 'শুধু প্রাপক বাতিল করতে পারেন।']);
        }

        if ($connection->status !== ConnectionStatus::Pending) {
            throw ValidationException::withMessages(['connection' => 'এই রিকোয়েস্ট আর অপেক্ষমাণ নেই।']);
        }

        $connection->update([
            'status' => ConnectionStatus::Declined,
            'responded_at' => now(),
        ]);

        return $connection;
    }

    public function cancel(Connection $connection, User $user): void
    {
        if ((int) $connection->requester_id !== (int) $user->id) {
            throw ValidationException::withMessages(['connection' => 'শুধু পাঠক রিকোয়েস্ট তুলতে পারেন।']);
        }

        if ($connection->status !== ConnectionStatus::Pending) {
            throw ValidationException::withMessages(['connection' => 'এই রিকোয়েস্ট আর অপেক্ষমাণ নেই।']);
        }

        $connection->delete();
    }

    /**
     * @return list<array{id: int, status: string, status_label: string, direction: string, other_name: string, other_phone: ?string, other_email: ?string, relation: ?string, can_accept: bool, can_cancel: bool, can_decline: bool}>
     */
    public function listFor(User $user): array
    {
        return Connection::query()
            ->forUser($user)
            ->with(['requester', 'addressee', 'requesterRelation', 'addresseeRelation'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'accepted' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get()
            ->map(function (Connection $c) use ($user) {
                $other = $c->otherUser($user);
                $incoming = (int) $c->addressee_id === (int) $user->id;

                return [
                    'id' => $c->id,
                    'status' => $c->status->value,
                    'status_label' => $c->status->label(),
                    'direction' => $incoming ? 'incoming' : 'outgoing',
                    'other_name' => $other->name,
                    'other_phone' => $other->phone,
                    'other_email' => $other->email,
                    'relation' => $c->relationFor($user)?->name,
                    'can_accept' => $incoming && $c->status === ConnectionStatus::Pending,
                    'can_decline' => $incoming && $c->status === ConnectionStatus::Pending,
                    'can_cancel' => ! $incoming && $c->status === ConnectionStatus::Pending,
                ];
            })
            ->all();
    }

    public function findUserByPhoneOrEmail(string $raw): ?User
    {
        $value = trim(Bn::toEnglishDigits($raw));

        if ($value === '') {
            return null;
        }

        if (str_contains($value, '@')) {
            return User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($value)])->first();
        }

        $phone = Phone::normalize($value);

        if ($phone === null || ! preg_match('/^01\d{9}$/', $phone)) {
            return null;
        }

        return User::query()
            ->where(function ($q) use ($phone) {
                $q->where('phone', $phone)
                    ->orWhere('phone', '88'.$phone)
                    ->orWhere('phone', '880'.ltrim($phone, '0'));
            })
            ->first();
    }

    private function reinvite(Connection $existing, User $requester, User $other, RelationType $relation): Connection
    {
        $existing->update([
            'requester_id' => $requester->id,
            'addressee_id' => $other->id,
            'requester_relation_id' => $relation->id,
            'addressee_relation_id' => null,
            'status' => ConnectionStatus::Pending,
            'responded_at' => null,
            'blocked_by' => null,
        ]);

        $this->ensureLocalContact($requester, $other, $relation, $existing, $relation->name);

        return $existing->fresh();
    }

    private function ensureLocalContact(
        User $owner,
        User $linked,
        RelationType $relation,
        Connection $connection,
        ?string $nickname,
    ): void {
        $name = trim((string) ($nickname ?: $relation->name));
        if ($name === '') {
            $name = $relation->name;
        }

        $contact = Contact::withoutGlobalScopes()
            ->where('user_id', $owner->id)
            ->where(function ($q) use ($linked) {
                $q->where('linked_user_id', $linked->id)
                    ->orWhere(fn ($q2) => $q2->whereNotNull('phone')->where('phone', $linked->phone));
            })
            ->orderBy('id')
            ->first();

        if ($contact) {
            $contact->fill([
                'phone' => $contact->phone ?: $linked->phone,
                'relation_type_id' => $contact->relation_type_id ?: $relation->id,
                'linked_user_id' => $linked->id,
                'connection_id' => $connection->id,
            ])->save();

            return;
        }

        Contact::create([
            'user_id' => $owner->id,
            'name' => $name, // local nickname only — never User.name
            'phone' => $linked->phone,
            'relation_type_id' => $relation->id,
            'linked_user_id' => $linked->id,
            'connection_id' => $connection->id,
        ]);
    }

    private function linkExistingContacts(Connection $connection): void
    {
        foreach ([$connection->requester_id, $connection->addressee_id] as $ownerId) {
            $otherId = (int) $ownerId === (int) $connection->requester_id
                ? $connection->addressee_id
                : $connection->requester_id;

            Contact::withoutGlobalScopes()
                ->where('user_id', $ownerId)
                ->where(function ($q) use ($otherId, $connection) {
                    $q->where('linked_user_id', $otherId)
                        ->orWhere('connection_id', $connection->id);
                })
                ->update([
                    'linked_user_id' => $otherId,
                    'connection_id' => $connection->id,
                ]);
        }
    }

    private function relationForUser(User $user, int $relationTypeId): RelationType
    {
        $relation = RelationType::ownedBy($user)->whereKey($relationTypeId)->first();

        if (! $relation) {
            throw ValidationException::withMessages(['relation_type_id' => 'সম্পর্ক বেছে নিন।']);
        }

        return $relation;
    }

}
