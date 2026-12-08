<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoPurgeService
{
    /**
     * Remove every general user and their data. Keeps admins table + users with admin role.
     * System defaults (user_id null categories/purposes/relations) stay.
     *
     * @return array{deleted_users:int, kept_users:int, kept_admins:int}
     */
    public function purgeDemoUsers(): array
    {
        $keepIds = User::query()
            ->where('role', UserRole::Admin)
            ->pluck('id')
            ->all();

        $deleteIds = User::query()
            ->when($keepIds !== [], fn ($q) => $q->whereNotIn('id', $keepIds))
            ->pluck('id')
            ->all();

        DB::transaction(function () use ($deleteIds) {
            if ($deleteIds === []) {
                return;
            }

            $this->detachFamilyGraph($deleteIds);
            $this->deleteUserOwnedRows($deleteIds);

            User::query()->whereIn('id', $deleteIds)->update(['current_book_id' => null]);
            User::query()->whereIn('id', $deleteIds)->delete();
        });

        // Drop leftover manage-panel rows that are not the configured super admin.
        $keepAdminEmail = (string) env('SUPER_ADMIN_EMAIL', 'admin@ghorerhisab.local');
        Admin::query()->where('email', '!=', $keepAdminEmail)->delete();

        return [
            'deleted_users' => count($deleteIds),
            'kept_users' => User::query()->count(),
            'kept_admins' => Admin::query()->count(),
        ];
    }

    /** @param  list<int>  $userIds */
    private function detachFamilyGraph(array $userIds): void
    {
        if (Schema::hasTable('messages')) {
            DB::table('messages')->whereIn('user_id', $userIds)->delete();
        }

        if (Schema::hasTable('conversation_user')) {
            $conversationIds = DB::table('conversation_user')
                ->whereIn('user_id', $userIds)
                ->pluck('conversation_id')
                ->unique()
                ->all();

            DB::table('conversation_user')->whereIn('user_id', $userIds)->delete();

            if ($conversationIds !== [] && Schema::hasTable('conversations')) {
                $orphans = DB::table('conversations')
                    ->whereIn('id', $conversationIds)
                    ->whereIn('created_by', $userIds)
                    ->pluck('id')
                    ->all();

                if ($orphans !== []) {
                    if (Schema::hasTable('messages')) {
                        DB::table('messages')->whereIn('conversation_id', $orphans)->delete();
                    }
                    DB::table('conversation_user')->whereIn('conversation_id', $orphans)->delete();
                    DB::table('conversations')->whereIn('id', $orphans)->delete();
                }
            }
        }

        if (Schema::hasTable('shared_transfers')) {
            DB::table('shared_transfers')
                ->where(function ($q) use ($userIds) {
                    $q->whereIn('sender_id', $userIds)->orWhereIn('receiver_id', $userIds);
                })
                ->delete();
        }

        if (Schema::hasTable('connections')) {
            DB::table('connections')
                ->where(function ($q) use ($userIds) {
                    $q->whereIn('requester_id', $userIds)->orWhereIn('addressee_id', $userIds);
                })
                ->delete();
        }

        if (Schema::hasTable('contacts') && Schema::hasColumn('contacts', 'linked_user_id')) {
            DB::table('contacts')->whereIn('linked_user_id', $userIds)->update([
                'linked_user_id' => null,
                'connection_id' => null,
            ]);
        }
    }

    /** @param  list<int>  $userIds */
    private function deleteUserOwnedRows(array $userIds): void
    {
        // Break account FK restrict before deleting wallets.
        if (Schema::hasTable('transactions')) {
            DB::table('transactions')->whereIn('user_id', $userIds)->delete();
        }

        if (Schema::hasTable('loans')) {
            DB::table('loans')->whereIn('user_id', $userIds)->delete();
        }

        foreach ([
            'contacts',
            'accounts',
            'books',
            'notification_settings',
            'login_histories',
            'categories',
            'purposes',
            'relation_types',
            'user_error_logs',
        ] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'user_id')) {
                DB::table($table)->whereIn('user_id', $userIds)->delete();
            }
        }

        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('notifiable_type', User::class)
                ->whereIn('notifiable_id', $userIds)
                ->delete();
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->whereIn('user_id', $userIds)->delete();
        }

        if (Schema::hasTable('password_reset_tokens')) {
            $emails = User::query()->whereIn('id', $userIds)->pluck('email')->all();
            if ($emails !== []) {
                DB::table('password_reset_tokens')->whereIn('email', $emails)->delete();
            }
        }
    }
}
