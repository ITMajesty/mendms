<?php
$logPath = __DIR__ . '/../storage/logs/laravel.log';
$outputPath = __DIR__ . '/error_tail.txt';
if (file_exists($logPath)) {
    $lines = file($logPath);
    $last = array_slice($lines, -120);
    file_put_contents($outputPath, implode('', $last));
    echo "Done";
} else {
    echo "Log not found";
}
