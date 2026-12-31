<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiKeyTest extends TestCase
{
    public function test_a_key_gives_access_to_its_scopes(): void
    {
        $user = $this->signInWith('development:development', 'moderate:search');

        $key = $this->postJson('/api/user/api-key/reader', ['scopes' => ['users.read' => true, 'servers.read' => false]])
            ->assertOk()
            ->assertJsonPath('keys.0.scopes', '["users.read"]')
            ->json('key');
        $this->assertSame(64, strlen($key));

        $headers = ['X-GUARDSMAN-USER-ID' => $user->id, 'X-GUARDSMAN-API-KEY' => $key];
        $this->getJson('/api/users/staff', $headers)->assertOk()->assertJson(['username' => 'staff']);
        $this->getJson('/api/users/staff', ['X-GUARDSMAN-API-KEY' => 'wrong'] + $headers)->assertUnauthorized();
    }

    public function test_a_key_cannot_have_more_permissions_than_its_owner(): void
    {
        $this->signInWith('development:development');

        $this->postJson('/api/user/api-key/a', ['scopes' => ['servers.execute' => true]])->assertForbidden();
        $this->postJson('/api/user/api-key/a', ['scopes' => ['users.read' => false]])->assertBadRequest();
        $this->assertDatabaseEmpty('api_keys');
    }
}
