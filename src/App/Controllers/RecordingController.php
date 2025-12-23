<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\RecordingService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Psr7\Stream;

class RecordingController
{
    public function __construct(
        private RecordingService $recordingService,
        private TemplateRenderer $renderer
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        // In a real multi-tenant system, recordings might be prefixed with tenant_id
        $search = $tenantId ? "tenant-{$tenantId}-" : null;
        
        $recordings = $this->recordingService->getRecordings($search);

        return $this->renderer->template($response, 'recordings.latte', [
            'user' => $_SESSION['user'],
            'recordings' => $recordings
        ]);
    }

    public function download(Request $request, Response $response, array $args): Response
    {
        $filename = $args['filename'];
        $path = $this->recordingService->getRecordingPath($filename);

        if (!$path) {
            return $response->withStatus(404);
        }

        $stream = new Stream(fopen($path, 'rb'));

        return $response
            ->withHeader('Content-Type', 'audio/wav')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withHeader('Content-Length', filesize($path))
            ->withBody($stream);
    }

    public function stream(Request $request, Response $response, array $args): Response
    {
        $filename = $args['filename'];
        $path = $this->recordingService->getRecordingPath($filename);

        if (!$path) {
            return $response->withStatus(404);
        }

        $stream = new Stream(fopen($path, 'rb'));

        return $response
            ->withHeader('Content-Type', 'audio/wav')
            ->withBody($stream);
    }
}
