#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI only.\n");
}

require_once __DIR__.'/app/bootstrap.php';

if (empty($GLOBALS['SYNCVIET_INSTALLED'])) {
    fwrite(STDERR, '['.date('Y-m-d H:i:s')."] SyncViet is not installed yet (missing config.php).\n");
    exit(0);
}

$task = isset($argv[1]) && is_string($argv[1]) ? strtolower(trim($argv[1])) : 'all';
if (! in_array($task, ['all', 'publish', 'indexnow', 'audit', 'cleanup'], true)) {
    fwrite(STDERR, "Usage: php cron.php [all|publish|indexnow|audit|cleanup]\n");
    exit(1);
}

try {
    $result = \SyncViet\Seo::runCron($task, $task === 'audit');
    $line = '['.date('Y-m-d H:i:s').'] task='.$task.' '.json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
    echo $line;

    $logDir = __DIR__.'/storage/logs';
    if (! is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logFile = $logDir.'/cron.log';
    if (is_file($logFile) && (@filesize($logFile) ?: 0) > 1_048_576) {
        @rename($logFile, $logDir.'/cron.prev.log');
    }
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
} catch (\Throwable $e) {
    $err = '['.date('Y-m-d H:i:s').'] ERROR: '.$e->getMessage()."\n";
    fwrite(STDERR, $err);
    exit(1);
}
