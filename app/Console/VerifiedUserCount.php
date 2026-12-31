<?php

namespace App\Console;

use Illuminate\Support\Facades\DB;
use App\Console\StatisticsManager;

class VerifiedUserCount
{
    public function __invoke()
    {
        StatisticsManager::shiftDataByIndex(DB::table("users")->count(), "users");
    }
}
