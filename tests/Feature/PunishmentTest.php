<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PunishmentTest extends TestCase
{
    private User $player;

    protected function setUp(): void
    {
        parent::setUp();

        $this->signInWith('moderate:moderate', 'moderate:search');
        $this->player = $this->makeUser('player');
        config(['guardsman.discord_token' => 'secret']);
    }

    public function test_a_punishment_without_expiry_is_permanent(): void
    {
        $this->punish([])->assertOk()->assertJsonPath('punishments.0.expires', null);
    }

    public function test_a_punishment_can_expire(): void
    {
        $this->punish(['expires' => '2030-01-02T03:04:05.000Z'])
            ->assertOk()
            ->assertJsonPath('punishments.0.expires', strtotime('2030-01-02T03:04:05Z'));
    }

    public function test_an_unreadable_expiry_does_not_become_a_permanent_punishment(): void
    {
        $this->punish(['expires' => 'someday'])->assertBadRequest();
        $this->assertDatabaseEmpty('punishments');
    }

    #[TestWith([null])]
    #[TestWith([0])]
    public function test_the_discord_bot_can_add_a_permanent_punishment(?int $expires): void
    {
        $this->postJson("/api/discord/user/{$this->player->id}/punishment", [
            'type' => 1, 'reason' => 'reason', 'expires' => $expires, 'evidence' => [], 'moderator' => 1,
        ], ['Authorization' => 'secret'])->assertOk()->assertJsonPath('punishments.0.expires', null);
    }

    public function test_a_punishment_is_disabled_reinstated_and_deleted(): void
    {
        $id = $this->punish([])->json('id');

        $this->deleteJson("/api/user/player/punishment/$id/disable")->assertOk()->assertJsonPath('punishments.0.active', 0);
        $this->patchJson("/api/user/player/punishment/$id/reinstate")->assertOk()->assertJsonPath('punishments.0.active', 1);
        $this->deleteJson("/api/user/player/punishment/$id/full")->assertOk()->assertJsonPath('punishments', []);
    }

    public function test_evidence_is_returned_for_its_own_punishment(): void
    {
        Storage::fake('public');
        $id = $this->punish([])->json('id');

        $this->getJson("/api/user/{$this->player->id}/punishment/$id/evidence")->assertNotFound();
        $this->patchJson("/api/user/{$this->player->id}/punishment/$id/evidence", ['data' => ['data:text/plain;base64,YQ==']])->assertOk();
        $this->assertSame(
            'data:text/plain;base64,YQ==',
            $this->getJson("/api/user/{$this->player->id}/punishment/$id/evidence")->assertOk()->getContent(),
        );
    }

    private function punish(array $fields)
    {
        return $this->postJson("/api/user/{$this->player->id}/punishment", ['type' => 1, 'reason' => 'reason'] + $fields);
    }
}
