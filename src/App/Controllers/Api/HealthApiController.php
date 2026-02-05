<?php

namespace Jezebel\App\Controllers\Api;

use Jezebel\Core\Maintenance\SystemHealthService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class HealthApiController
{
    public function __construct(
        private readonly SystemHealthService $healthService
    ) {
    }

    public function status(Request $request, Response $response): Response
    {
        $report = $this->healthService->getHealthReport();
        
        $response->getBody()->write(json_encode($report));
        return $response->withHeader('Content-Type', 'application/json');
    }
}
