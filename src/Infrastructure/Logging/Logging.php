<?php

namespace Jezebel\Infrastructure\Logging;

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

class Logging
{
    private Logger $loggerObject;
    private array $handler = [];

    public Logger $logger {
        get {
            $dateformat = 'Y-m-d H:i:s';
            $output = "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n";
            $this->handler['local'] = new RotatingFileHandler(__DIR__ . '/../../../var/logs/app.log', 0, Level::Debug);
            $this->handler['local']->setFormatter(new LineFormatter($output, $dateformat));
            $this->loggerObject = new Logger('jezebel');
            $this->loggerObject->pushHandler($this->handler['local']);
            return $this->loggerObject;
        }
    }

}