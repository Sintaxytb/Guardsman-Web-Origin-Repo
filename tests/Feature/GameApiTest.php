<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureGameAPIHasAuthorization;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GameApiTest extends TestCase
{
    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['12'])]
    #[TestWith(['%'])]
    public function test_only_a_whitelisted_place_can_connect(?string $placeId): void
    {
        DB::table('groups')->insert(['group_name' => 'Group', 'group_id' => 1, 'games' => '[123, {"place_id": 456}]']);

        $this->postJson('/api/game/job', [], array_filter(['Roblox-Id' => $placeId], fn ($id) => $id !== null))
            ->assertUnauthorized()
            ->assertJson(['message' => 'ENOAUTH']);
    }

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

    public function test_an_exploit_log_keeps_its_action_and_details_apart(): void
    {
        $this->withoutMiddleware(EnsureGameAPIHasAuthorization::class);

        $this->postJson('/api/game/job/exploit-log', [
            'username' => 'someone', 'user_id' => 8123456789, 'code' => 'SPEED', 'action' => 'Kick', 'details' => ['speed' => 99],
        ])->assertOk();

        $this->assertDatabaseHas('ae_logs', ['action' => 'Kick', 'details' => '{"speed":99}']);
    }
}
