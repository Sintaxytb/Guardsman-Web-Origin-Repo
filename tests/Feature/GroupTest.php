<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->signInWith('administrate:manage-group', 'administrate:manage-permissions');
        $this->postJson('/api/group/create', ['groupName' => 'Group', 'groupId' => 1234])->assertOk();
    }

    public function test_updating_a_role_leaves_the_others_alone(): void
    {
        $this->createRole('Leader');
        $this->createRole('Member');

        $this->patchJson("/api/group/{$this->groupId()}/role", [
            'role_name' => 'Leader', 'position' => 9, 'permissions' => ['game:notify' => true],
        ])->assertOk()
            ->assertJsonPath('roles.0.position', 9)
            ->assertJsonPath('roles.1.role_name', 'Member')
            ->assertJsonPath('roles.1.position', 1);
    }

    public function test_a_member_keeps_the_roles_that_stay_selected(): void
    {
        $leader = $this->createRole('Leader');
        $member = $this->createRole('Member');
        [$first, $second] = [$this->makeUser('first')->id, $this->makeUser('second')->id];

        $this->setRoles($first, [$leader, $member]);
        $this->setRoles($second, [$leader]);
        $this->setRoles($first, [$leader]);
        $this->assertEquals([[$first, $second], []], $this->members());

        $this->setRoles($first, []);
        $this->assertEquals([[$second], []], $this->members());
    }

    public function test_deleting_a_role_takes_it_from_its_members(): void
    {
        $leader = $this->createRole('Leader');
        $member = $this->createRole('Member');
        $user = $this->makeUser('someone');
        $this->setRoles($user->id, [$leader, $member]);

        $this->deleteJson("/api/group/{$this->groupId()}/role", ['role_id' => $leader])->assertOk();

        $this->assertSame([(string) $this->groupId() => [$member]], json_decode($user->fresh()->group_roles, true));
    }

    public function test_deleting_a_group_deletes_everything_it_owns(): void
    {
        $this->createRole('Leader');
        $this->postJson("/api/group/{$this->groupId()}/permission", ['action' => 'a', 'subject' => 'b'])->assertOk();

        $this->deleteJson("/api/group/{$this->groupId()}")->assertOk();

        $this->assertDatabaseEmpty('groups');
        $this->assertDatabaseEmpty('group_roles');
        $this->assertDatabaseEmpty('group_permissions');
    }

    public function test_a_place_is_whitelisted_for_one_group_only(): void
    {
        $this->postJson('/api/group/create', ['groupName' => 'Other', 'groupId' => 5678])->assertOk();
        $other = DB::table('groups')->where('group_id', 5678)->value('id');
        DB::table('groups')->where('id', $this->groupId())->update(['games' => '[{"place_id": 111}]']);

        $this->postJson("/api/group/{$this->groupId()}/game", ['placeId' => '139418294903518'])
            ->assertOk()->assertJsonPath('games', [111, 139418294903518]);
        $this->postJson("/api/group/$other/game", ['placeId' => '111'])
            ->assertConflict()->assertJsonPath('group', 'Group');
        $this->postJson("/api/group/$other/game", ['placeId' => 'roblox.com/games/1'])->assertBadRequest();
        $this->postJson('/api/group/999/game', ['placeId' => '222'])->assertNotFound();

        $this->deleteJson("/api/group/{$this->groupId()}/game/111")
            ->assertOk()->assertJsonPath('games', [139418294903518]);
        $this->postJson("/api/group/$other/game", ['placeId' => '111'])->assertOk();
    }

    private function groupId(): int
    {
        return DB::table('groups')->value('id');
    }

    private function createRole(string $name): int
    {
        $this->postJson("/api/group/{$this->groupId()}/role", [
            'role_name' => $name, 'position' => 1, 'permissions' => [],
        ])->assertOk();

        return DB::table('group_roles')->where('role_name', $name)->value('id');
    }

    private function setRoles(int $userId, array $roles): void
    {
        $this->patchJson("/api/user/$userId/group/{$this->groupId()}/roles", ['roles' => $roles])->assertOk();
    }

    private function members(): array
    {
        return DB::table('group_roles')->orderBy('id')->pluck('members')->map(fn ($members) => json_decode($members))->all();
    }
}
