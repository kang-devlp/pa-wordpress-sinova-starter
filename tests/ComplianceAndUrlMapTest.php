<?php

declare(strict_types=1);

final class ComplianceAndUrlMapTest extends PA_Sinova_TestCase {
    public function testCriteriaSpecsHaveExact35UniqueItems(): void {
        $specs = pa_sinova_compliance_criteria_specs();
        $this->assertCount(35, $specs);

        $berkala = 0;
        $wajib   = 0;
        $codes   = array();
        foreach ($specs as $sp) {
            $this->assertCount(5, $sp);
            $codes[$sp[0]] = true;
            if ($sp[1] === 'berkala') {
                $berkala++;
            } elseif ($sp[1] === 'wajib') {
                $wajib++;
            }
        }
        $this->assertSame(24, $berkala);
        $this->assertSame(11, $wajib);
        $this->assertCount(35, $codes);
    }

    public function testCsvSafeCellNeutralizesFormulaPrefixes(): void {
        $this->assertSame("'=cmd|' /C calc'!A0", pa_sinova_csv_safe_cell("=cmd|' /C calc'!A0"));
        $this->assertSame("'+SUM(A1:A2)", pa_sinova_csv_safe_cell("+SUM(A1:A2)"));
        $this->assertSame("'-1+1", pa_sinova_csv_safe_cell("-1+1"));
        $this->assertSame("'@SUM", pa_sinova_csv_safe_cell("@SUM"));
        $this->assertSame("https://pa-satker.go.id/lra/", pa_sinova_csv_safe_cell("https://pa-satker.go.id/lra/"));
    }

    public function testUrlMapCsvMatchesSpecsAndTemplateFile(): void {
        $specs = pa_sinova_compliance_criteria_specs();
        $csv   = pa_sinova_build_url_map_csv($specs, 'Pengadilan Agama (Template Baku)', 'https://pa-satker.go.id');

        $this->assertSame(0, strpos($csv, "\xEF\xBB\xBF"));
        $lines = preg_split("/\r\n|\n|\r/", trim(substr($csv, 3)));
        $this->assertTrue(is_array($lines));
        $this->assertCount(36, $lines);

        $diskCsvPath = PA_SINOVA_ROOT . '/docs/SINOVA-URL-MAP.csv';
        $this->assertTrue(is_file($diskCsvPath), 'docs/SINOVA-URL-MAP.csv must exist');
        $diskCsv = (string) file_get_contents($diskCsvPath);
        $this->assertSame($csv, $diskCsv, 'docs/SINOVA-URL-MAP.csv must stay synchronized with pa_sinova_compliance_criteria_specs()');
    }
}
