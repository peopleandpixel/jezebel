<?php

namespace Jezebel\Core;

use Jezebel\Infrastructure\Logging\Logging;

class Core
{

    private Logging $logger;

    public function __construct() {
        // Only log startup once, or use a better way to detect real app startup
        // $this->logger = new Logging();
        // $this->logger->logger->info('Starting Application');
    }

}