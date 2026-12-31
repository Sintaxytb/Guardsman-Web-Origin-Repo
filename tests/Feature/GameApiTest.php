<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureGameAPIHasAuthorization;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GameApiTest extends TestCase
{
    public function test_a_server_starts_reports_players_and_stops(): void
    {
        $this->withoutMiddleware(EnsureGameAPIHasAuthorization::class);
        $server = ['isVip' => false, 'gameName' => 'Game', 'placeId' => 123];

        $this->postJson('/api/game/job', $server)->assertUnauthorized();
        config(['guardsman.game_key' => 'key']);
        $this->postJson('/api/game/job', $server, ['Authorization' => 'wrong'])->assertUnauthorized();
        $token = $this->postJson('/api/game/job', $server, ['Authorization' => 'key'])->assertOk()->json('token');

        $headers = ['X-GUARDSMAN-SERVER-TOKEN' => $token];
        $this->patchJson('/api/game/job', ['players' => [['roblox_id' => 8123456789]]], $headers)->assertOk();
        $this->assertDatabaseHas('servers', ['job_id' => 'job', 'player_count' => 1]);

        $this->postJson('/api/game/job/player/8123456789', ['username' => 'newcomer'], $headers)->assertOk();
        $this->postJson('/api/game/job/player/8123456789/hash', ['hash' => 'abc', 'account_name' => 'newcomer'], $headers)->assertOk();
        $this->assertDatabaseHas('fingerprints', ['user_id' => 8123456789, 'hash' => 'abc']);

        $this->deleteJson('/api/game/job', [], $headers)->assertOk();
        $this->assertDatabaseEmpty('servers');
    }
}
