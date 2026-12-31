<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiTokenTest extends TestCase
{
    public function test_the_discord_api_refuses_everyone_while_no_token_is_configured(): void
    {
        config(['guardsman.discord_token' => null]);
        $this->getJson('/api/discord/search/a')->assertUnauthorized();

        config(['guardsman.discord_token' => '']);
        $this->getJson('/api/discord/search/a')->assertUnauthorized();
        $this->getJson('/api/discord/search/a', ['Authorization' => ''])->assertUnauthorized();
    }

    public function test_the_discord_api_accepts_only_its_token(): void
    {
        config(['guardsman.discord_token' => 'secret']);

        $this->getJson('/api/discord/search/a', ['Authorization' => 'other'])->assertUnauthorized();
        $this->getJson('/api/discord/search/a', ['Authorization' => 'secret'])->assertOk();
    }

    public function test_no_setting_is_read_from_the_environment_outside_the_configuration(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path(), \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression('/\benv\(/', file_get_contents($file), $file->getFilename());
        }
    }
}
