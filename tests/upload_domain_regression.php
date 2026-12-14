<?php

require_once __DIR__ . '/../app/controllers/SongController.php';

function uploadExpect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$controller = (new ReflectionClass(SongController::class))->newInstanceWithoutConstructor();
$iniByteLimit = new ReflectionMethod(SongController::class, 'iniByteLimit');
$formatByteLimit = new ReflectionMethod(SongController::class, 'formatByteLimit');
$audioExtension = new ReflectionMethod(SongController::class, 'audioExtensionForUpload');

uploadExpect($iniByteLimit->invoke($controller, '2M') === 2097152, 'PHP megabyte limits should convert to bytes');
uploadExpect($iniByteLimit->invoke($controller, '1.5G') === 1610612736, 'decimal PHP limits should convert to bytes');
uploadExpect($formatByteLimit->invoke($controller, 52428800) === '50 MB', '50 MB label should not lose its trailing zero');
uploadExpect($formatByteLimit->invoke($controller, 8126464) === '7.8 MB', 'hosting limits should have a readable label');

$mp3Path = tempnam(sys_get_temp_dir(), 'vibebox-mp3-');
$wavPath = tempnam(sys_get_temp_dir(), 'vibebox-wav-');
$invalidPath = tempnam(sys_get_temp_dir(), 'vibebox-invalid-');

$frame = "\xFF\xFB\x90\x64" . str_repeat("\0", 413);
file_put_contents($mp3Path, str_repeat($frame, 4));
$samples = str_repeat("\0", 16000);
file_put_contents($wavPath, 'RIFF' . pack('V', 36 + strlen($samples)) . 'WAVEfmt ' .
    pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16) . 'data' . pack('V', strlen($samples)) . $samples);
file_put_contents($invalidPath, "ID3\x04\x00\x00\x00\x00\x00\x00");

uploadExpect(
    $audioExtension->invoke($controller, ['name' => 'track.mp3', 'tmp_name' => $mp3Path]) === 'mp3',
    'MP3 signature fallback should work when hosting reports a generic MIME'
);
uploadExpect(
    $audioExtension->invoke($controller, ['name' => 'track.wav', 'tmp_name' => $wavPath]) === 'wav',
    'WAV signature fallback should work when hosting reports a generic MIME'
);
uploadExpect(
    $audioExtension->invoke($controller, ['name' => 'track.mp3', 'tmp_name' => $invalidPath]) === null,
    'an ID3 marker without audio frames must not pass validation'
);
uploadExpect($audioExtension->invoke($controller, ['name' => 'track.mp3', 'tmp_name' => $wavPath]) === null,
    'WAV renamed as MP3 must not pass validation');

foreach ([$mp3Path, $wavPath, $invalidPath] as $path) {
    @unlink($path);
}

$songController = file_get_contents(__DIR__ . '/../app/controllers/SongController.php');
$uploadView = file_get_contents(__DIR__ . '/../app/views/songs/upload.php');
$baseController = file_get_contents(__DIR__ . '/../core/Controller.php');

uploadExpect(str_contains($songController, 'POST_TOO_LARGE'), 'oversized multipart requests should return a specific error');
uploadExpect(str_contains($songController, 'INVALID_AUDIO_TYPE'), 'invalid audio should return a specific error');
uploadExpect(str_contains($songController, 'INVALID_CSRF'), 'AJAX upload should return JSON for expired sessions');
uploadExpect(str_contains($baseController, 'isValidCsrfToken'), 'shared CSRF validation should support AJAX endpoints');
uploadExpect(str_contains($uploadView, 'uploadMaxBytes'), 'upload UI should receive the real server file limit');
uploadExpect(str_contains($uploadView, 'postMaxBytes'), 'upload UI should validate the full multipart request');
uploadExpect(!str_contains($uploadView, 'file exceeds 50MB'), 'upload UI should not hardcode a misleading 50 MB limit');

echo "Domain upload regression checks passed.\n";
