<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Models\Connection;
use App\Models\RelationType;
use App\Models\User;
use App\Services\UserSetupService;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FamilyInviteTest extends TestCase
{
    use RefreshDatabase;

    private User $karim;

    private User $father;

    private int $relationId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultDataSeeder::class);

        $setup = app(UserSetupService::class);
        $this->karim = User::factory()->create([
            'name' => 'করিম',
            'email' => 'karim-test@example.com',
            'phone' => '01711999001',
        ]);
        $this->father = User::factory()->create([
            'name' => 'Md Nurul Islam',
            'email' => 'nurul-test@example.com',
            'phone' => '01711999002',
        ]);
        $setup->setUp($this->karim);
        $setup->setUp($this->father);

        $this->relationId = (int) RelationType::withoutGlobalScopes()
            ->whereNull('user_id')
            ->where('name', 'বাবা')
            ->value('id');
    }

    public function test_invite_by_phone_creates_pending_without_changing_their_name(): void
    {
        $this->actingAs($this->karim)
            ->post(route('family.store'), [
                'identifier' => '01711999002',
                'relation_type_id' => $this->relationId,
                'nickname' => 'আব্বা',
            ])
            ->assertRedirect(route('family.index'));

        $connection = Connection::query()->forUser($this->karim)->first();
        $this->assertNotNull($connection);
        $this->assertSame(ConnectionStatus::Pending, $connection->status);
        $this->assertSame((int) $this->karim->id, (int) $connection->requester_id);
        $this->assertSame((int) $this->father->id, (int) $connection->addressee_id);

        $this->assertDatabaseHas('users', [
            'id' => $this->father->id,
            'name' => 'Md Nurul Islam',
        ]);

        $this->assertDatabaseHas('contacts', [
            'user_id' => $this->karim->id,
            'name' => 'আব্বা',
            'linked_user_id' => $this->father->id,
        ]);
    }

    public function test_invite_by_email_works(): void
    {
        $this->actingAs($this->karim)
            ->post(route('family.store'), [
                'identifier' => 'nurul-test@example.com',
                'relation_type_id' => $this->relationId,
            ])
            ->assertRedirect(route('family.index'));

        $this->assertDatabaseHas('connections', [
            'requester_id' => $this->karim->id,
            'addressee_id' => $this->father->id,
            'status' => ConnectionStatus::Pending->value,
        ]);
    }

    public function test_invite_unknown_phone_fails(): void
    {
        $this->actingAs($this->karim)
            ->post(route('family.store'), [
                'identifier' => '01711999999',
                'relation_type_id' => $this->relationId,
            ])
            ->assertSessionHasErrors('identifier');
    }

    public function test_cannot_invite_by_typing_their_name(): void
    {
        $this->actingAs($this->karim)
            ->post(route('family.store'), [
                'identifier' => 'Md Nurul Islam',
                'relation_type_id' => $this->relationId,
            ])
            ->assertSessionHasErrors('identifier');
    }

    public function test_addressee_can_accept_and_name_stays_locked(): void
    {
        $this->actingAs($this->karim)->post(route('family.store'), [
            'identifier' => $this->father->phone,
            'relation_type_id' => $this->relationId,
            'nickname' => 'আব্বা',
        ]);

        $connection = Connection::query()->forUser($this->karim)->firstOrFail();
        $childRelation = (int) RelationType::withoutGlobalScopes()
            ->whereNull('user_id')
            ->where('name', 'সন্তান')
            ->value('id');

        $this->actingAs($this->father)
            ->post(route('family.accept', $connection), [
                'relation_type_id' => $childRelation,
            ])
            ->assertRedirect();

        $connection->refresh();
        $this->assertSame(ConnectionStatus::Accepted, $connection->status);
        $this->assertSame($childRelation, (int) $connection->addressee_relation_id);

        $this->assertDatabaseHas('users', ['id' => $this->father->id, 'name' => 'Md Nurul Islam']);
        $this->assertDatabaseHas('users', ['id' => $this->karim->id, 'name' => 'করিম']);
    }

    public function test_family_pages_render(): void
    {
        $this->actingAs($this->karim)->get(route('family.index'))->assertOk();
        $this->actingAs($this->karim)->get(route('family.create'))->assertOk();
    }
}
