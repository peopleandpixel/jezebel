<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\CDR\CDRService;
use Jezebel\Core\Queue\QueueService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class CDRController
{
    public function __construct(
        private CDRService $cdrService,
        private QueueService $queueService,
        private TemplateRenderer $renderer
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        // Import new CDRs in background
        try {
            $this->queueService->addTask('cdr_import');
        } catch (\Exception $e) {
            error_log("Failed to queue CDR import: " . $e->getMessage());
        }

        $params = $request->getQueryParams();
        $page = isset($params['page']) ? (int)$params['page'] : 1;
        $sort = $params['sort'] ?? 'calldate';
        $direction = $params['direction'] ?? 'DESC';
        $filters = [
            'search' => $params['search'] ?? '',
            'disposition' => $params['disposition'] ?? '',
        ];

        $limit = 20;
        $offset = ($page - 1) * $limit;
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;

        $cdrs = $this->cdrService->getAll($limit, $offset, $sort, $direction, $filters, $tenantId);
        $total = $this->cdrService->count($filters, $tenantId);
        $pages = ceil($total / $limit);

        return $this->renderer->template($response, 'cdr.latte', [
            'user' => $_SESSION['user'],
            'cdrs' => $cdrs,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'sort' => $sort,
            'direction' => $direction,
            'filters' => $filters
        ]);
    }
}
