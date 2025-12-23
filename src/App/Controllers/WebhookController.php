<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Webhook\WebhookService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class WebhookController
{
    public function __construct(
        private WebhookService $webhookService,
        private TemplateRenderer $renderer
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $webhooks = $this->webhookService->getAll($tenantId);
        
        return $this->renderer->template($response, 'webhooks/index.latte', [
            'user' => $_SESSION['user'],
            'webhooks' => $webhooks,
            'flash' => $this->getFlash()
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $data = $request->getParsedBody();
        
        $this->webhookService->save([
            'id' => isset($data['id']) && $data['id'] !== '' ? (int)$data['id'] : null,
            'name' => $data['name'],
            'url' => $data['url'],
            'event_type' => $data['event_type'],
            'is_enabled' => isset($data['is_enabled'])
        ], $tenantId);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Webhook saved successfully'];
        return $response->withHeader('Location', '/webhooks')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $this->webhookService->delete((int)$args['id'], $tenantId);
        
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Webhook deleted successfully'];
        return $response->withHeader('Location', '/webhooks')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
