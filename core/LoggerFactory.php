<?php
namespace App\User\Core;

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

class LoggerFactory
{
    public static function create(string $channel, string $filename, int $level = Logger::DEBUG): Logger
    {
        $logger = new Logger($channel);

        $logFile = __DIR__ . '/../../logs/' . $filename;

        // Format: [2025-07-28 12:34:56] [ERROR] message
        $output = "[%datetime%] [%level_name%] %message% %context%\n";
        $formatter = new LineFormatter($output, 'Y-m-d H:i:s', true, true);

        $stream = new StreamHandler($logFile, $level);
        $stream->setFormatter($formatter);

        $logger->pushHandler($stream);

        return $logger;
    }
}