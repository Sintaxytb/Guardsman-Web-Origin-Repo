<?php

namespace Tests\Feature;

use Tests\TestCase;

class UserLookupTest extends TestCase
{
    public function test_a_signed_in_user_never_gets_the_profile_of_someone_else(): void
    {
        $this->makeRole('Owner', 100, ['administrate:manage-panel']);
        $moderator = $this->makeUser('moderator');
        // the Guardsman id of the moderator is also the ROBLOX id of the owner
        $this->makeUser('owner', ['Owner'], ['roblox_id' => (string) $moderator->id]);
        $this->makeUser((string) $moderator->id, ['Owner']);

        $this->actingAs($moderator, 'sanctum')
            ->getJson('/api/user')
            ->assertOk()
            ->assertJson(['username' => 'moderator', 'permissions' => []]);
    }

    public function test_the_discord_bot_gets_the_user_it_asked_for(): void
    {
        config(['guardsman.discord_token' => 'secret']);
        $user = $this->makeUser('someone');
        $this->makeUser('other', ['Player'], ['roblox_id' => (string) $user->id]);

        $this->getJson("/api/discord/user/$user->id", ['Authorization' => 'secret'])
            ->assertOk()
            ->assertJson(['username' => 'someone']);
    }

    public function test_a_username_starting_with_the_id_of_someone_else_finds_its_owner(): void
    {
        $this->signInWith('moderate:search');
        $first = $this->makeUser('first');
        $this->makeUser("{$first->id}abc");

        $this->getJson("/api/user/{$first->id}abc")->assertJson(['username' => "{$first->id}abc"]);
        $this->getJson("/api/user/{$first->id}abcd")->assertNotFound();
        $this->getJson("/api/user/$first->id")->assertJson(['username' => 'first']);
    }
}
