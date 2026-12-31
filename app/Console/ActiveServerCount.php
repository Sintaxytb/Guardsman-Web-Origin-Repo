<?php

namespace App\Console;

use Illuminate\Support\Facades\DB;
use App\Console\StatisticsManager;

class ActiveServerCount
{
    public function __invoke()
    {
        StatisticsManager::shiftDataByIndex(DB::table("servers")->count(), "servers");
        StatisticsManager::shiftDataByIndex((int) DB::table("servers")->sum("player_count"), "players");
    }
}
