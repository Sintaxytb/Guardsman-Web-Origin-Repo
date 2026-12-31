<?php

// env() returns null everywhere else once "php artisan config:cache" has run,
// so the application must read these values with config().
return [

    'roblox_cookie' => env('ROBLOX_USER_COOKIE'),

    // Shared secrets. An API whose secret is empty refuses every request.
    'game_key' => env('GUARDSMAN_MASTER_GAME_KEY'),
    'discord_token' => env('GUARDSMAN_DISCORD_TOKEN'),

    'alt_webhook' => env('GUARDSMAN_ALT_WEBHOOK'),
    'exploit_webhook' => env('GUARDSMAN_EXPLOIT_WEBHOOK'),

    // JSON arrays: the universes to notify, and the Open Cloud key of each one.
    'publishing_places' => json_decode(env('GUARDSMAN_PUBLISHING_PLACES') ?: '[]', true) ?? [],
    'publishing_keys' => json_decode(env('GUARDSMAN_PUBLISHING_KEYS') ?: '[]', true) ?? [],

    'electron_port' => env('VITE_ELECTRON_AUTH_PORT'),

    'roblox_oauth' => [
        'client_id' => env('VITE_ROBLOX_OAUTH_CLIENT_ID'),
        'client_secret' => env('ROBLOX_OAUTH_CLIENT_SECRET'),
    ],

    'discord_oauth' => [
        'client_id' => env('VITE_DISCORD_OAUTH_CLIENT_ID'),
        'client_secret' => env('DISCORD_OAUTH_CLIENT_SECRET'),
    ],

];
