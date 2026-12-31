<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ThumbnailTest extends TestCase
{
    public function test_a_finished_thumbnail_is_cached(): void
    {
        $this->signInWith();
        Http::fakeSequence()
            ->push(['data' => [['state' => 'Pending', 'imageUrl' => '']]])
            ->push(['data' => [['state' => 'Completed', 'imageUrl' => 'https://image']]]);

        $this->getJson('/api/thumbnail/1')->assertJsonPath('data.0.state', 'Pending');
        $this->getJson('/api/thumbnail/1')->assertJsonPath('data.0.imageUrl', 'https://image');
        $this->getJson('/api/thumbnail/1')->assertJsonPath('data.0.imageUrl', 'https://image');
        Http::assertSentCount(2);
    }

    public function test_an_unavailable_roblox_is_reported(): void
    {
        $this->signInWith();
        Http::fake(['*' => Http::response('', 500)]);

        $this->getJson('/api/thumbnail/1')->assertStatus(502);
    }
}
