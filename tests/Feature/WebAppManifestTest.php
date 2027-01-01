<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebAppManifestTest extends TestCase
{
    public function test_pages_link_the_manifest_and_the_touch_icon(): void
    {
        $this->get('/sign-in')
            ->assertSee('<link rel="manifest" href="/manifest.json">', false)
            ->assertSee('<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">', false);

        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
    }

    public function test_every_manifest_icon_exists_at_its_declared_size(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertNotEmpty($manifest['icons']);

        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));

            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }
    }
}
