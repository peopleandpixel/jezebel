<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\BlacklistService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class BlacklistController
{
    public function __construct(
        private BlacklistService $blacklistService,
        private TemplateRenderer $renderer
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $entries = $this->blacklistService->getAll($tenantId);
        return $this->renderer->template($response, 'blacklist/index.latte', [
            'user' => $_SESSION['user'],
            'entries' => $entries,
            'flash' => $this->getFlash()
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'blacklist/edit.latte', [
            'user' => $_SESSION['user'],
            'entry' => null,
            'isNew' => true
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $entry = $this->blacklistService->findById((int)$args['id'], $tenantId);
        return $this->renderer->template($response, 'blacklist/edit.latte', [
            'user' => $_SESSION['user'],
            'entry' => $entry,
            'isNew' => false
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $data = $request->getParsedBody();
        $this->blacklistService->save([
            'id' => isset($data['id']) && $data['id'] !== '' ? (int)$data['id'] : null,
            'number' => $data['number'],
            'description' => $data['description']
        ], $tenantId);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Blacklist entry saved successfully'];
        return $response->withHeader('Location', '/blacklist')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $this->blacklistService->delete((int)$args['id'], $tenantId);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Blacklist entry deleted successfully'];
        return $response->withHeader('Location', '/blacklist')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
