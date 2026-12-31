<?php

namespace App\Support;

use Imskyyc\RbxcloudPhp\MessagingService;

class RobloxMessaging
{
    /** Sends a message to the servers of every configured universe. */
    public static function publish(array $message, string $topic = "guardsmanapidata"): void
    {
        self::publishRaw(json_encode($message), $topic);
    }

    public static function publishRaw(string $message, string $topic): void
    {
        $keys = config("guardsman.publishing_keys");

        foreach (config("guardsman.publishing_places") as $index => $universeId) {
            if (empty($keys[$index])) {
                continue;
            }

            MessagingService::publishMessage($universeId, $topic, $keys[$index], $message);
        }
    }
}
