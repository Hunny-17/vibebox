<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Validator.php';

define('MIN_PASSWORD_LENGTH', 8);
define('MAX_PASSWORD_LENGTH', 72);

function stabilizationExpect(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

final class StabilizationMediaProbe extends Controller
{
    public function __construct() {}

    public function replace(string $dir, callable $write): void
    {
        $this->replaceMediaFile($dir, 'before.test', 'after.test', $write);
    }
}

stabilizationExpect(Validator::duration(3605) === '1:00:05', 'Hour duration formatting');
stabilizationExpect(Validator::duration(59) === '00:59', 'Sub-minute duration formatting');
$valid = 'Aa1!' . str_repeat('a', 68);
stabilizationExpect(Validator::password($valid) === null, 'Password at bcrypt limit is accepted');
stabilizationExpect(Validator::password($valid . 'a') !== null, 'Password beyond bcrypt limit is rejected');
stabilizationExpect(Validator::password(substr($valid, 0, 10) . "\0") !== null, 'NUL is rejected before hashing');

$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vibebox-media-test-' . bin2hex(random_bytes(8)) . DIRECTORY_SEPARATOR;
if (!mkdir($dir)) throw new RuntimeException('Cannot create isolated media test directory');
try {
    $probe = new StabilizationMediaProbe();
    file_put_contents($dir . 'before.test', 'existing media');
    file_put_contents($dir . 'after.test', 'replacement media');
    $fault = new RuntimeException('Simulated database write failure');
    try {
        $probe->replace($dir, static function () use ($fault) { throw $fault; });
        throw new LogicException('Expected simulated write failure');
    } catch (RuntimeException $e) {
        stabilizationExpect($e === $fault, 'Original failure is propagated');
    }
    stabilizationExpect(is_file($dir . 'before.test') && !is_file($dir . 'after.test'), 'Write failure preserves old media');
    file_put_contents($dir . 'after.test', 'replacement media');
    $probe->replace($dir, static function () use ($dir) {
        stabilizationExpect(is_file($dir . 'before.test'), 'Old file exists during database write');
        return true;
    });
    stabilizationExpect(!is_file($dir . 'before.test') && is_file($dir . 'after.test'), 'Success cleans old media only');
} finally {
    foreach (['before.test', 'after.test'] as $file) if (is_file($dir . $file)) unlink($dir . $file);
    rmdir($dir);
}
echo "Stabilization regression PASS\n";
