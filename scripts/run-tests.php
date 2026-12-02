#!/usr/bin/env php
<?php
/**
 * Zero-dependency PHPUnit-compatible test runner for PA SINOVA Starter Kit.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

error_reporting(E_ALL);
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

require __DIR__ . '/../tests/TestSupport.php';

$testFiles = glob(__DIR__ . '/../tests/*Test.php');
if (!is_array($testFiles) || empty($testFiles)) {
    fwrite(STDERR, "No test files found under tests/.\n");
    exit(1);
}
sort($testFiles, SORT_STRING);

$beforeClasses = get_declared_classes();
foreach ($testFiles as $file) {
    require_once $file;
}
$afterClasses = get_declared_classes();
$newClasses   = array_diff($afterClasses, $beforeClasses);

$totalTests      = 0;
$totalAssertions = 0;
$failures        = array();

foreach ($newClasses as $cls) {
    if (!is_subclass_of($cls, PA_Sinova_TestCase::class)) {
        continue;
    }
    $ref = new \ReflectionClass($cls);
    if ($ref->isAbstract()) {
        continue;
    }
    foreach ($ref->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
        if (strpos($method->getName(), 'test') !== 0) {
            continue;
        }
        $totalTests++;
        /** @var PA_Sinova_TestCase $instance */
        $instance = new $cls();
        try {
            $instance->setUp();
            $method->invoke($instance);
            $totalAssertions += $instance->assertionCount;
            fwrite(STDOUT, '.');
        } catch (\Throwable $e) {
            $totalAssertions += $instance->assertionCount;
            $failures[]       = "{$cls}::{$method->getName()}() — {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})";
            fwrite(STDOUT, 'F');
        }
    }
}

fwrite(STDOUT, "\n");
if (!empty($failures)) {
    fwrite(STDERR, "\nFAILURES ({$totalTests} tests, {$totalAssertions} assertions):\n");
    foreach ($failures as $i => $msg) {
        fwrite(STDERR, '  ' . ($i + 1) . ") {$msg}\n");
    }
    exit(1);
}

fwrite(STDOUT, "OK ({$totalTests} tests, {$totalAssertions} assertions, 0 failures)\n");
exit(0);
