<?php

namespace Tests;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__ . '/../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /** @param string[] $permissions Nodes the role has, such as "moderate:search". */
    protected function makeRole(string $name, int $position, array $permissions = []): void
    {
        DB::table('roles')->insert([
            'name' => $name,
            'position' => $position,
            'permissions' => json_encode((object) array_fill_keys($permissions, true)),
        ]);
    }

    protected function makeUser(string $username, array $roles = ['Player'], array $fields = []): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'roblox_id' => (string) random_int(5_000_000_000, 9_000_000_000),
            'roles' => json_encode($roles),
            ...$fields,
        ]);

        return User::findOrFail($id);
    }

    /** Signs in a user whose only role has exactly these permissions. */
    protected function signInWith(string ...$permissions): User
    {
        $this->makeRole('Staff', 50, $permissions);
        $user = $this->makeUser('staff', ['Staff']);
        $this->actingAs($user, 'sanctum');

        return $user;
    }
}
