<?php

declare(strict_types=1);

final class VersionAndCodenameTest extends PA_Sinova_TestCase {
    public function testCodenameMappingMatchesStarGenerations(): void {
        $this->assertSame('Altair', pa_sinova_version_codename('1.0'));
        $this->assertSame('Baham', pa_sinova_version_codename('2.6.5'));
        $this->assertSame('Canopus', pa_sinova_version_codename('3.0'));
        $this->assertSame('Dubhe', pa_sinova_version_codename('4.0'));
        $this->assertSame('', pa_sinova_version_codename('invalid'));
    }

    public function testFormatVersionLabelNeverAltersNumericVersion(): void {
        $this->assertSame('v3.0 — Canopus', pa_sinova_format_version_label('3.0'));
        $this->assertSame('3.0 — Canopus', pa_sinova_format_version_label('v3.0', false));
        $this->assertSame('v2.6.5 — Baham', pa_sinova_format_version_label('2.6.5'));
    }

    public function testVersionParityAcrossPluginFiles(): void {
        $wrapperSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-plugin-wrapper/pa-sinova-starter.php');
        $manifest   = json_decode((string) file_get_contents(PA_SINOVA_ROOT . '/version.json'), true);

        $this->assertTrue(is_array($manifest));
        $this->assertSame(PA_SINOVA_STARTER_VERSION, (string) ($manifest['version'] ?? ''));
        $this->assertSame(PA_SINOVA_STARTER_CODENAME, (string) ($manifest['codename'] ?? ''));
        $this->assertStringContainsString('* Version: ' . PA_SINOVA_STARTER_VERSION, $wrapperSrc);
        $this->assertSame(11, count(pa_sinova_core_module_files()));
        $this->assertTrue(function_exists('pa_sinova_flyer_catalog'));
    }
}
