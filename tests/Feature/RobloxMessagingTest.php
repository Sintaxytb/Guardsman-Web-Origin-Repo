<?php

namespace Tests\Feature;

use App\Support\RobloxMessaging;
use Tests\TestCase;

class RobloxMessagingTest extends TestCase
{
    public function test_an_action_without_an_open_cloud_key_is_reported(): void
    {
        config(['guardsman.publishing_places' => [], 'guardsman.publishing_keys' => []]);
        $this->signInWith('manage:servers', 'development:remote-execute');

        $this->postJson('/api/game/1/message/guardsmanapidata', ['message' => '[]'])
            ->assertStatus(502)->assertJsonPath('success', false);
        $this->postJson('/api/game/1/close-server', ['reason' => 'test'])->assertStatus(502);
    }

    public function test_the_refusal_of_roblox_is_reported(): void
    {
        $this->assertNull(RobloxMessaging::failure(''));
        $this->assertNull(RobloxMessaging::failure('{}'));
        $this->assertSame('no answer', RobloxMessaging::failure(false));
        $this->assertSame('Invalid API Key', RobloxMessaging::failure('{"errors":[{"code":0,"message":"Invalid API Key"}]}'));
        $this->assertSame('Scope missing', RobloxMessaging::failure('{"code":"PERMISSION_DENIED","message":"Scope missing"}'));
        $this->assertSame('Bad gateway', RobloxMessaging::failure('Bad gateway'));
    }
}
