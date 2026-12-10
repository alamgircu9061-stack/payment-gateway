<?php
/**
 * Logging Utility
 * Structured logging with levels and context
 */

declare(strict_types=1);

namespace PaymentGateway;

class Logger
{
    private static array $levels = [
        'debug' => 100,
        'info' => 200,
        'notice' => 250,
        'warning' => 300,
        'error' => 400,
        'critical' => 500,
        'alert' => 550,
        'emergency' => 600,
    ];

    private static string $logFile = LOG_FILE;
    private static int $minLevel = 100;

    public static function init(string $logFile = '', int $minLevel = 100): void
    {
        if ($logFile) {
            self::$logFile = $logFile;
        }
        self::$minLevel = $minLevel;
    }

    public static function log(string $level, string $message, array $context = []): void
    {
        $level = strtolower($level);
        if (!isset(self::$levels[$level]) || self::$levels[$level] < self::$minLevel) {
            return;
        }

        $context = self::maskSensitive($context);

        $timestamp = date('Y-m-d H:i:s.u');
        $contextJson = empty($context) ? '' : ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $entry = "[{$timestamp}] " . strtoupper($level) . ": {$message}{$contextJson}\n";

        $dir = dirname(self::$logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        @file_put_contents(self::$logFile, $entry, FILE_APPEND | LOCK_EX);
        self::rotateLogs();
    }

    /**
     * Replace values of sensitive keys (tokens, passwords, secrets, auth headers) with ***.
     */
    public static function maskSensitive(array $data): array
    {
        $pattern = '/authorization|auth[-_]?token|token|secret|passw(or)?d|signature|api[-_]?key|store_passwd|card|cvv|x-km-auth/i';
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::maskSensitive($value);
            } elseif (is_string($key) && preg_match($pattern, $key)) {
                $data[$key] = '***';
            }
        }
        return $data;
    }

    public static function debug(string $message, array $context = []): void
    {
        self::log('debug', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('info', $message, $context);
    }

    public static function notice(string $message, array $context = []): void
    {
        self::log('notice', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('error', $message, $context);
    }

    public static function critical(string $message, array $context = []): void
    {
        self::log('critical', $message, $context);
    }

    public static function alert(string $message, array $context = []): void
    {
        self::log('alert', $message, $context);
    }

    public static function emergency(string $message, array $context = []): void
    {
        self::log('emergency', $message, $context);
    }

    public static function payment(string $message, array $context = []): void
    {
        self::log('info', "[PAYMENT] {$message}", $context);
    }

    public static function gateway(string $gateway, string $message, array $context = []): void
    {
        self::log('info', "[GATEWAY:{$gateway}] {$message}", $context);
    }

    public static function security(string $message, array $context = []): void
    {
        self::log('warning', "[SECURITY] {$message}", $context);
    }

    private static function rotateLogs(): void
    {
        $files = glob(dirname(self::$logFile) . '/app-*.log');
        if (count($files) > LOG_MAX_FILES) {
            usort($files, fn($a, $b) => filemtime($a) - filemtime($b));
            $toDelete = array_slice($files, 0, count($files) - LOG_MAX_FILES);
            foreach ($toDelete as $file) {
                @unlink($file);
            }
        }
    }
}