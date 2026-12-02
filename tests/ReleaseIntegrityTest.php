<?php

declare(strict_types=1);

final class ReleaseIntegrityTest extends PA_Sinova_TestCase {
    public function testEd25519SignAndVerifyRoundtrip(): void {
        if (!function_exists('sodium_crypto_sign_keypair')) {
            $this->fail('ext-sodium must be enabled to test release signatures.');
        }

        $kp     = sodium_crypto_sign_keypair();
        $secKey = sodium_crypto_sign_secretkey($kp);
        $pubKey = sodium_crypto_sign_publickey($kp);

        $manifest = array(
            'version'      => '3.0',
            'build'        => '20261203-1',
            'repo'         => 'kang-devlp/pa-wordpress-sinova-starter',
            'zip_sha256'   => str_repeat('a', 64),
            'files_sha256' => array(
                'wordpress-mu-plugins/00-pa-sinova-config.php' => str_repeat('b', 64),
            ),
        );

        $canonical                   = pa_sinova_release_canonical_payload($manifest);
        $manifest['signature_ed25519'] = base64_encode(sodium_crypto_sign_detached($canonical, $secKey));

        $ok = pa_sinova_verify_manifest_signature($manifest, array($pubKey));
        $this->assertTrue($ok['ok']);
        $this->assertTrue($ok['verified']);
        $this->assertSame('ed25519', $ok['algo']);

        // Tampering a single field must reject immediately
        $tampered               = $manifest;
        $tampered['zip_sha256'] = str_repeat('c', 64);
        $badTamper              = pa_sinova_verify_manifest_signature($tampered, array($pubKey));
        $this->assertFalse($badTamper['ok']);
        $this->assertFalse($badTamper['verified']);

        // Wrong public key must reject
        $otherKp  = sodium_crypto_sign_keypair();
        $otherPub = sodium_crypto_sign_publickey($otherKp);
        $badKey   = pa_sinova_verify_manifest_signature($manifest, array($otherPub));
        $this->assertFalse($badKey['ok']);

        // Missing signature must reject when public key is enforced
        $unsigned = $manifest;
        unset($unsigned['signature_ed25519']);
        $badMissing = pa_sinova_verify_manifest_signature($unsigned, array($pubKey));
        $this->assertFalse($badMissing['ok']);
    }

    public function testSha256AssetVerification(): void {
        $bytes = "<?php\n// sample module\n";
        $hash  = hash('sha256', $bytes);
        $map   = array('wordpress-mu-plugins/sample.php' => $hash);

        $pass = pa_sinova_verify_asset_sha256('wordpress-mu-plugins/sample.php', $bytes, $map);
        $this->assertTrue($pass['ok']);

        $tamper = pa_sinova_verify_asset_sha256('wordpress-mu-plugins/sample.php', $bytes . ' ', $map);
        $this->assertFalse($tamper['ok']);

        $unlisted = pa_sinova_verify_asset_sha256('wordpress-mu-plugins/unknown.php', $bytes, $map);
        $this->assertFalse($unlisted['ok']);
    }

    public function testValidateRemoteAssetBlocksMaliciousPayloads(): void {
        $validSvg = str_repeat(' ', 10) . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">' . str_repeat('<rect width="10" height="10"/>', 6) . '</svg>';
        $this->assertTrue(pa_sinova_validate_remote_asset('flyer.svg', $validSvg)['ok']);

        $xssSvg = '<svg xmlns="http://www.w3.org/2000/svg">' . str_repeat('<rect/>', 15) . '<script>alert(1)</script></svg>';
        $this->assertFalse(pa_sinova_validate_remote_asset('flyer.svg', $xssSvg)['ok']);

        $onloadSvg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)">' . str_repeat('<rect/>', 15) . '</svg>';
        $this->assertFalse(pa_sinova_validate_remote_asset('flyer.svg', $onloadSvg)['ok']);

        $truncPhp = "<?php\n" . str_repeat("echo 1;\n", 80) . "// [" . "truncated for diff " . "preview]\n";
        $this->assertFalse(pa_sinova_validate_remote_asset('test.php', $truncPhp)['ok']);

        $validCsv = "No,Kode,Kriteria\n1,B1.1,Rencana Aksi\n";
        $this->assertTrue(pa_sinova_validate_remote_asset('docs/SINOVA-URL-MAP.csv', $validCsv)['ok']);
        $phpInCsv = "No,Kode\n1,<?php system('id'); ?>\n";
        $this->assertFalse(pa_sinova_validate_remote_asset('docs/SINOVA-URL-MAP.csv', $phpInCsv)['ok']);
    }

    public function testSignedRepositoryManifestAndChecksumsMatchDisk(): void {
        $manifest = json_decode((string) file_get_contents(PA_SINOVA_ROOT . '/version.json'), true);
        $this->assertTrue(is_array($manifest));
        $this->assertNotEmpty($manifest['signature_ed25519'] ?? '', 'version.json must be signed.');

        $sigRes = pa_sinova_verify_manifest_signature($manifest);
        $this->assertTrue($sigRes['ok'], $sigRes['reason']);
        $this->assertTrue($sigRes['verified'], $sigRes['reason']);

        $filesSha = $manifest['files_sha256'] ?? array();
        $this->assertGreaterThan(15, count($filesSha));
        foreach ($filesSha as $rel => $expected) {
            $abs = PA_SINOVA_ROOT . '/' . ltrim((string) $rel, '/');
            $this->assertTrue(is_file($abs), "Missing signed file {$rel}");
            $this->assertSame(strtolower((string) $expected), strtolower((string) hash_file('sha256', $abs)), "Hash mismatch for {$rel}");
        }

        $zipPath = PA_SINOVA_ROOT . '/dist/pa-sinova-starter.zip';
        $this->assertTrue(is_file($zipPath), 'dist/pa-sinova-starter.zip missing');
        $this->assertSame(strtolower((string) ($manifest['zip_sha256'] ?? '')), strtolower((string) hash_file('sha256', $zipPath)));

        $csPath = PA_SINOVA_ROOT . '/dist/CHECKSUMS.sha256';
        $this->assertTrue(is_file($csPath), 'dist/CHECKSUMS.sha256 missing');
        $csRaw = trim((string) file_get_contents($csPath));
        $this->assertStringContainsString('dist/pa-sinova-starter.zip', $csRaw);
    }
}
