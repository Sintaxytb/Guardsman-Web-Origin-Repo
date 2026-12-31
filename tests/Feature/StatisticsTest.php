<?php

namespace Tests\Feature;

use App\Console\ActiveServerCount;
use App\Console\StatisticsManager;
use App\Console\VerifiedUserCount;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/guardsman-' . uniqid();
        mkdir($this->directory);
        $this->app->usePublicPath($this->directory);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob("$this->directory/*"));
        rmdir($this->directory);

        parent::tearDown();
    }

    public function test_the_first_run_creates_complete_points(): void
    {
        $this->makeUser('someone');
        DB::table('servers')->insert([
            'job_id' => 'a', 'token' => 'a', 'game_name' => 'Game', 'place_id' => '1', 'player_count' => 12,
        ]);

        (new VerifiedUserCount)();
        (new ActiveServerCount)();

        $points = $this->points();
        $this->assertCount(5, $points);
        $this->assertSame(['users' => 0, 'servers' => 0, 'players' => 0], $points[0]);
        $this->assertSame(['users' => 1, 'servers' => 1, 'players' => 12], $points[4]);
    }

    public function test_each_series_moves_on_its_own_and_forgets_its_oldest_value(): void
    {
        foreach ([1, 2, 3, 4, 5, 6] as $players) {
            StatisticsManager::shiftDataByIndex($players, 'players');
        }
        StatisticsManager::shiftDataByIndex(9, 'users');

        $this->assertSame([2, 3, 4, 5, 6], array_column($this->points(), 'players'));
        $this->assertSame([0, 0, 0, 0, 9], array_column($this->points(), 'users'));
    }

    private function points(): array
    {
        return json_decode(file_get_contents("$this->directory/statistics.json"), true);
    }
}
