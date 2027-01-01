<?php

namespace App\Support;

use Imskyyc\RbxcloudPhp\MessagingService;

class RobloxMessaging
{
    /** Sends a message to the servers of every configured universe. Returns why it failed, or null. */
    public static function publish(array $message, string $topic = "guardsmanapidata"): ?string
    {
        return self::publishRaw(json_encode($message), $topic);
    }

    public static function publishRaw(string $message, string $topic): ?string
    {
        $error = "GUARDSMAN_PUBLISHING_PLACES and GUARDSMAN_PUBLISHING_KEYS are not set.";
        $errors = [];
        $keys = config("guardsman.publishing_keys");

        foreach (config("guardsman.publishing_places") as $index => $universeId) {
            if (empty($keys[$index])) {
                continue;
            }

            $error = null;
            $reason = self::failure(MessagingService::publishMessage($universeId, $topic, $keys[$index], $message));

            if ($reason !== null) {
                $errors[] = "ROBLOX refused the message to universe $universeId: $reason";
            }
        }

        return $errors ? implode(" ", $errors) : $error;
    }

    /** ROBLOX answers with an empty body when it accepts a message. */
    public static function failure(string|bool|null $response): ?string
    {
        if (!is_string($response)) {
            return "no answer";
        }

        $data = json_decode($response, true);

        if (trim($response) === "" || $data === []) {
            return null;
        }

        return $data["errors"][0]["message"] ?? $data["message"] ?? mb_substr($response, 0, 200);
    }
}
