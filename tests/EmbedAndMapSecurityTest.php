<?php

declare(strict_types=1);

final class EmbedAndMapSecurityTest extends PA_Sinova_TestCase {
    public function testSanitizeHttpsEmbedUrlRejectsUnsafeSchemes(): void {
        $empty = pa_sinova_sanitize_https_embed_url('');
        $this->assertTrue($empty['valid']);
        $this->assertSame('', $empty['url']);

        $https = pa_sinova_sanitize_https_embed_url('https://sipp.pa-bintuhan.go.id/Slide_sidang');
        $this->assertTrue($https['valid']);
        $this->assertSame('https://sipp.pa-bintuhan.go.id', $https['origin']);

        $http = pa_sinova_sanitize_https_embed_url('http://example.com/page');
        $this->assertFalse($http['valid']);

        $js = pa_sinova_sanitize_https_embed_url('javascript:alert(1)');
        $this->assertFalse($js['valid']);

        $creds = pa_sinova_sanitize_https_embed_url('https://user:pass@example.com/');
        $this->assertFalse($creds['valid']);
    }

    public function testParseMapEmbedFormats(): void {
        $place = pa_sinova_parse_map_embed('https://www.google.com/maps/place/Pengadilan+Agama+Bintuhan/@-4.789,103.337,15z');
        $this->assertSame('Google Maps', $place['provider']);
        $this->assertStringContainsString('output=embed', $place['embed_url']);

        $coords = pa_sinova_parse_map_embed('https://www.google.com/maps/@-4.7891,103.3372,14z');
        $this->assertStringContainsString('-4.7891%2C103.3372', $coords['embed_url']);

        $myMaps = pa_sinova_parse_map_embed('https://www.google.com/maps/d/viewer?mid=1AbCdEfG');
        $this->assertSame('Google My Maps', $myMaps['provider']);
        $this->assertStringContainsString('/maps/d/embed?mid=1AbCdEfG', $myMaps['embed_url']);

        $short = pa_sinova_parse_map_embed('https://maps.app.goo.gl/xyz123', '', 'Pengadilan Agama Contoh');
        $this->assertTrue($short['is_fallback_embed']);
        $this->assertStringContainsString('output=embed', $short['embed_url']);

        $iframeHtml = '<iframe src="https://www.google.com/maps/embed?pb=!1m18" width="600"></iframe>';
        $fromIf     = pa_sinova_parse_map_embed($iframeHtml);
        $this->assertStringContainsString('/maps/embed', $fromIf['embed_url']);
    }

    public function testSanitizeLoginSlugBlocksReservedWords(): void {
        $ok = pa_sinova_sanitize_login_slug('masuk-pa-contoh');
        $this->assertTrue($ok['valid']);
        $this->assertSame('masuk-pa-contoh', $ok['slug']);

        $tooShort = pa_sinova_sanitize_login_slug('abc');
        $this->assertFalse($tooShort['valid']);

        foreach (array('wp-admin', 'admin', 'login', 'dashboard', 'beranda', 'sitemap') as $reserved) {
            $res = pa_sinova_sanitize_login_slug($reserved);
            $this->assertFalse($res['valid'], "Reserved slug '{$reserved}' must be rejected.");
        }
    }
}
