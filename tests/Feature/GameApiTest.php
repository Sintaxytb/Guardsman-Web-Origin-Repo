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

    private function startServer(): array
    {
        $this->withoutMiddleware(EnsureGameAPIHasAuthorization::class);
        config(['guardsman.game_key' => 'key']);

        $token = $this->postJson('/api/game/job', ['isVip' => false, 'gameName' => 'Game', 'placeId' => 123], ['Authorization' => 'key'])->json('token');

        return ['X-GUARDSMAN-SERVER-TOKEN' => $token];
    }

    public function test_a_game_learns_about_punishments_and_lifts_them(): void
    {
        $headers = $this->startServer();
        $user = $this->postJson('/api/game/job/player/8123456789', ['username' => 'newcomer'], $headers)->assertOk()->json('id');
        $report = fn () => $this->patchJson('/api/game/job', ['players' => [['roblox_id' => 8123456789], ['roblox_id' => 404]]], $headers)->assertOk();

        $report()->assertJsonCount(1, 'users')->assertJson(['users' => [['id' => $user, 'position' => 0, 'punishments' => []]]]);

        $punishment = $this->postJson("/api/game/job/player/$user/punishment", ['type' => 'GLOBAL_BAN', 'reason' => 'cheating', 'moderator' => $user], $headers)->assertOk()->json('id');
        $report()->assertJsonPath('users.0.punishments.0.id', $punishment);

        $lift = fn (array $headers, array $body = []) => $this->deleteJson("/api/game/job/player/$user/punishment/$punishment", $body, $headers);
        $lift(['X-GUARDSMAN-SERVER-TOKEN' => 'wrong'], ['moderator' => $user])->assertUnauthorized();
        $lift($headers)->assertBadRequest();
        $lift($headers, ['moderator' => $user])->assertOk();

        $this->assertDatabaseHas('punishments', ['id' => $punishment, 'active' => 0]);
        $report()->assertJsonPath('users.0.punishments', []);
    }

    public function test_an_exploit_log_keeps_its_action_and_details_apart(): void
    {
        $headers = $this->startServer();
        $log = ['username' => 'someone', 'user_id' => 8123456789, 'code' => 'SPEED', 'action' => 'Kick', 'details' => ['speed' => 99]];

        $this->postJson('/api/game/job/exploit-log', $log)->assertUnauthorized();
        $this->assertDatabaseEmpty('ae_logs');
        $this->postJson('/api/game/job/exploit-log', $log, $headers)->assertOk();

        $this->assertDatabaseHas('ae_logs', ['action' => 'Kick', 'details' => '{"speed":99}']);
    }
}
