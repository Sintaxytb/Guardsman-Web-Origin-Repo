<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    #[DataProvider('restrictedRequests')]
    public function test_a_moderator_cannot_reach_administration(string $method, string $path): void
    {
        $this->signInWith('moderate:search', 'moderate:moderate');

        $this->json($method, "/api/$path")->assertForbidden()->assertJson(['message' => 'ENOPERMS']);
    }

    public static function restrictedRequests(): array
    {
        return [
            ['PUT', 'roles/Staff'],
            ['DELETE', 'roles/Staff'],
            ['POST', 'permission'],
            ['DELETE', 'delete-user/staff'],
            ['POST', 'create-user'],
            ['PUT', 'shout'],
            ['GET', 'administrators'],
            ['GET', 'servers'],
            ['POST', 'game/1/remote-execute'],
            ['POST', 'remote-execute/1'],
            ['POST', 'game/1/close-server'],
            ['POST', 'game/1/message/topic'],
            ['GET', 'groups'],
            ['PATCH', 'user/1/group/1/roles'],
            ['POST', 'group/1/role'],
            ['POST', 'group/1/game'],
            ['DELETE', 'group/1/game/1'],
            ['POST', 'user/api-key/name'],
        ];
    }

    public function test_a_player_cannot_moderate(): void
    {
        $this->signInWith();

        $this->getJson('/api/user/staff')->assertForbidden();
        $this->postJson('/api/user/1/punishment')->assertForbidden();
        $this->getJson('/api/user')->assertOk();
    }

    public function test_a_role_can_move_up_to_the_highest_position(): void
    {
        $this->signInWith('administrate:manage-panel');
        $this->makeRole('Owner', 100);
        $this->makeRole('Helper', 5);

        $this->putJson('/api/roles/Helper', ['position' => '50', 'permissions' => '{}'])->assertOk();
        $this->assertDatabaseHas('roles', ['name' => 'Helper', 'position' => 50]);

        $this->putJson('/api/roles/Helper', ['permissions' => '{}'])->assertOk();
        $this->assertDatabaseHas('roles', ['name' => 'Helper', 'position' => 50]);

        $this->putJson('/api/roles/Staff', ['position' => 101, 'permissions' => '{}'])->assertForbidden();
        $this->putJson('/api/roles/New', ['position' => 51, 'permissions' => '{}'])->assertForbidden();
        $this->putJson('/api/roles/Owner', ['position' => 1, 'permissions' => '{}'])->assertForbidden();
        $this->deleteJson('/api/roles/Owner')->assertForbidden();
        $this->putJson('/api/roles/Helper', ['position' => 'high', 'permissions' => '{}'])->assertBadRequest();
    }

    public function test_the_highest_role_can_raise_itself(): void
    {
        $this->signInWith('administrate:manage-panel');

        $this->putJson('/api/roles/Staff', ['position' => 1000, 'permissions' => '{}'])->assertOk();
        $this->assertDatabaseHas('roles', ['name' => 'Staff', 'position' => 1000]);
    }

    public function test_the_right_permission_opens_the_route(): void
    {
        $this->signInWith('administrate:manage-panel');

        $this->putJson('/api/roles/Helper', ['position' => 5, 'permissions' => '{}'])->assertOk();
        $this->assertDatabaseHas('roles', ['name' => 'Helper']);

        $this->deleteJson('/api/roles/Helper')->assertOk();
        $this->assertDatabaseMissing('roles', ['name' => 'Helper']);
    }

    public function test_only_users_below_the_administrator_can_be_deleted(): void
    {
        $admin = $this->signInWith('administrate:make-user');
        $this->makeRole('Owner', 100);
        $this->makeUser('owner', ['Owner']);
        $this->makeUser('player');

        $this->deleteJson('/api/delete-user/owner')->assertForbidden();
        $this->deleteJson('/api/delete-user/player')->assertOk();

        $this->assertDatabaseHas('users', ['username' => 'owner']);
        $this->assertDatabaseMissing('users', ['username' => 'player']);
        $this->assertSame((string) $admin->id, DB::table('audit_logs')->value('user'));
    }

    public function test_password_guesses_are_limited(): void
    {
        foreach (range(1, 10) as $_) {
            $this->postJson('/api/user/login/guardsman', ['username' => 'a', 'password' => 'b'])->assertUnauthorized();
        }

        $this->postJson('/api/user/login/guardsman', ['username' => 'a', 'password' => 'b'])->assertTooManyRequests();
    }
}
