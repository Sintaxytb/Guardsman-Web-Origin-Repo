<?php

namespace Tests\Feature;

use Tests\TestCase;

class PanelPageTest extends TestCase
{
    public function test_the_panel_is_served_on_any_path(): void
    {
        $this->withoutVite();

        $this->get('/login')->assertOk()->assertSee('id="app"', false);
    }

    public function test_the_directories_laravel_writes_to_are_in_the_repository(): void
    {
        foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'logs', 'app/public'] as $directory) {
            $this->assertFileExists(storage_path("$directory/.gitignore"));
        }
    }
}
