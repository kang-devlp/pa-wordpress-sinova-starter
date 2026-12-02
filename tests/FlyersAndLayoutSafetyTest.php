<?php

declare(strict_types=1);

final class FlyersAndLayoutSafetyTest extends PA_Sinova_TestCase {
    public function testFiveOfficialEducationFlyersAreSafeSvg(): void {
        $cat = pa_sinova_flyer_catalog();
        $this->assertCount(5, $cat);

        foreach ($cat as $id => $meta) {
            $path = PA_SINOVA_ROOT . '/wordpress-mu-plugins/assets/' . $meta['file'];
            $this->assertTrue(is_file($path), "Missing SVG flyer: {$meta['file']}");
            $size = (int) filesize($path);
            $this->assertGreaterThan(500, $size);
            $this->assertLessThan(25600, $size, "Flyer {$meta['file']} must stay lightweight (<25 KB)");

            $raw = (string) file_get_contents($path);
            $this->assertStringContainsString('<svg', $raw);
            $this->assertFalse(stripos($raw, '<script') !== false, "SVG must not contain <script>: {$meta['file']}");
            $this->assertFalse((bool) preg_match('/\son[a-z]+\s*=/i', $raw), "SVG must not contain inline event handlers: {$meta['file']}");
            $this->assertFalse((bool) preg_match('/javascript\s*:/i', $raw), "SVG must not contain javascript: URIs: {$meta['file']}");

            $rendered = pa_sinova_flyer_render((string) $id);
            $this->assertStringContainsString($meta['file'], $rendered);
            $this->assertStringContainsString('<figure class="pa-flyer-figure">', $rendered);
        }
        $this->assertSame('', pa_sinova_flyer_render('nonexistent-id'));
    }

    public function testHomeLayoutPresetsAndLegacyBlockSanitization(): void {
        $presets = pa_sinova_home_layout_presets();
        foreach (array('bento_v3', 'citizen_v3', 'magazine_v3', 'classic_v2') as $key) {
            $this->assertTrue(isset($presets[$key]), "Missing preset {$key}");
            $san = pa_sinova_sanitize_home_blocks($presets[$key]['blocks']);
            $this->assertGreaterThan(3, count($san));
        }

        // Simulate legacy v2.x blocks missing newer v3.0 keys under E_ALL without PHP warnings
        $legacyInput = array(
            array('id' => 'blk_legacy_news', 'type' => 'news', 'x' => 1, 'y' => 1, 'w' => 6, 'h' => 1, 'config' => array()),
            array('id' => 'blk_legacy_hero', 'type' => 'hero_slider', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'config' => array()),
            array('id' => 'blk_legacy_sipp', 'type' => 'schedule', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'config' => array()),
        );
        $cleanLegacy = pa_sinova_sanitize_home_blocks($legacyInput);
        $this->assertCount(3, $cleanLegacy);
        $this->assertSame('news', $cleanLegacy[0]['type']);
        $this->assertSame('hero_slider', $cleanLegacy[1]['type']);
        $this->assertSame('schedule', $cleanLegacy[2]['type']);
        $this->assertSame(array(), $cleanLegacy[0]['config']);
    }

    public function testBuiltPluginZipHygiene(): void {
        $zipPath = PA_SINOVA_ROOT . '/dist/pa-sinova-starter.zip';
        $this->assertTrue(is_file($zipPath), 'dist/pa-sinova-starter.zip must exist');
        if (!class_exists('ZipArchive')) {
            $this->fail('ZipArchive extension required to inspect dist/pa-sinova-starter.zip');
        }

        $zip = new ZipArchive();
        $res = $zip->open($zipPath);
        $this->assertSame(true, $res, 'Unable to open dist/pa-sinova-starter.zip');

        $entries = array();
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name      = (string) $zip->getNameIndex($i);
            $entries[] = $name;
            $this->assertStringNotContainsString('/tests/', $name);
            $this->assertStringNotContainsString('.key', $name);
            $this->assertStringNotContainsString('/.git/', $name);
            $this->assertStringNotContainsString('/.env', $name);

            if (preg_match('#^pa-sinova-starter/wordpress-mu-plugins/[^/]+\.php$#', $name)) {
                $body = (string) $zip->getFromIndex($i);
                $this->assertFalse(
                    (bool) preg_match('/^[\s\*]*Plugin Name:/mi', $body),
                    "Packaged sub-module must use Module Name instead of Plugin Name: {$name}"
                );
            }
        }
        $zip->close();

        $this->assertTrue(in_array('pa-sinova-starter/docs/SINOVA-URL-MAP.csv', $entries, true), 'SINOVA-URL-MAP.csv missing inside ZIP');
        foreach (pa_sinova_flyer_catalog() as $meta) {
            $expected = 'pa-sinova-starter/wordpress-mu-plugins/assets/' . $meta['file'];
            $this->assertTrue(in_array($expected, $entries, true), "Missing flyer inside ZIP: {$expected}");
        }
    }
}
