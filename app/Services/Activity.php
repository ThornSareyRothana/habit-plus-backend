<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Activity
{
    public static function record(string $event, string $message, ?int $userId = null, string $level = 'Info'): void
    {
        DB::table('activity_log')->insert(['level' => $level, 'event' => $event, 'message' => $message, 'user_id' => $userId, 'created_at' => now()]);
    }
}
