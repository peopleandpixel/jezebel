<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Fax\FaxService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FaxController
{
    public function __construct(
        private FaxService $faxService,
        private TemplateRenderer $renderer
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $destinations = $this->faxService->getAll($tenantId);
        
        return $this->renderer->template($response, 'fax/index.latte', [
            'user' => $_SESSION['user'],
            'destinations' => $destinations,
            'flash' => $this->getFlash()
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $data = $request->getParsedBody();
        
        $this->faxService->save([
            'extension' => $data['extension'],
            'email' => $data['email']
        ], $tenantId);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Fax destination saved successfully'];
        return $response->withHeader('Location', '/fax')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
