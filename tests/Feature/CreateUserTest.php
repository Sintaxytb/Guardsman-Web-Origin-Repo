<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CreateUserTest extends TestCase
{
    private const FIELDS = [
        'username' => 'helper', 'roblox_id' => '8123456789', 'discord_id' => '123456789012345678',
        'password' => 'Passw0rd!', 'role' => 'Helper',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->signInWith('administrate:make-user');
        $this->makeRole('Helper', 10);
    }

    public function test_the_created_user_can_sign_in(): void
    {
        $this->postJson('/api/create-user', self::FIELDS)->assertOk();
        $this->postJson('/api/create-user', self::FIELDS)->assertConflict();
        $this->assertDatabaseHas('users', ['username' => 'helper', 'roles' => '["Helper"]']);

        Auth::shouldUse('web');
        $this->postJson('/api/user/login/guardsman', ['username' => 'helper', 'password' => 'Passw0rd!'])
            ->assertOk()
            ->assertCookie('jwt', null, false);
    }

    public function test_a_role_as_high_as_the_administrator_cannot_be_given(): void
    {
        $this->postJson('/api/create-user', ['role' => 'Staff'] + self::FIELDS)->assertForbidden();
        $this->postJson('/api/create-user', ['role' => 'Nothing'] + self::FIELDS)->assertNotFound();
        $this->postJson('/api/create-user', ['roblox_id' => 'abc'] + self::FIELDS)->assertBadRequest();
    }
}
