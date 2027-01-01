<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallableAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_picture_the_manifest_names_exists_in_the_size_it_says(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ([...$manifest['icons'], ...$manifest['screenshots']] as $picture) {
            $size = getimagesize(public_path($picture['src']));
            $this->assertSame($picture['sizes'], "{$size[0]}x{$size[1]}", $picture['src']);
        }

        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
    }

    public function test_the_service_worker_is_always_fresh_and_opens_no_session(): void
    {
        $response = $this->get('/sw.js')->assertOk();

        $this->assertStringContainsString('javascript', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame([], $response->headers->getCookies());
        $this->assertStringNotContainsString('{{', $response->getContent());
    }

    public function test_the_first_page_a_person_lands_on_can_be_installed(): void
    {
        $this->get('/login')->assertOk()->assertSee('rel="manifest"', escape: false);
    }
}
