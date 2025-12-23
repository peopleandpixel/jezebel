<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\TimeService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class TimeController
{
    public function __construct(
        private TimeService $timeService,
        private TemplateRenderer $renderer
    ) {}

    public function indexGroups(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $groups = $this->timeService->getAllTimeGroups($tenantId);
        return $this->renderer->template($response, 'time/groups_index.latte', [
            'user' => $_SESSION['user'],
            'groups' => $groups,
            'flash' => $this->getFlash()
        ]);
    }

    public function createGroup(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'time/group_edit.latte', [
            'user' => $_SESSION['user'],
            'group' => null,
            'isNew' => true
        ]);
    }

    public function editGroup(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $group = $this->timeService->findTimeGroupById((int)$args['id'], $tenantId);
        return $this->renderer->template($response, 'time/group_edit.latte', [
            'user' => $_SESSION['user'],
            'group' => $group,
            'isNew' => false
        ]);
    }

    public function storeGroup(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $data = $request->getParsedBody();
        $this->timeService->saveTimeGroup([
            'id' => isset($data['id']) && $data['id'] !== '' ? (int)$data['id'] : null,
            'name' => $data['name'],
            'description' => $data['description'],
            'time_definitions' => $data['time_definitions']
        ], $tenantId);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Time Group saved successfully'];
        return $response->withHeader('Location', '/time-groups')->withStatus(302);
    }

    public function deleteGroup(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $this->timeService->deleteTimeGroup((int)$args['id'], $tenantId);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Time Group deleted successfully'];
        return $response->withHeader('Location', '/time-groups')->withStatus(302);
    }

    public function indexConditions(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $conditions = $this->timeService->getAllTimeConditions($tenantId);
        return $this->renderer->template($response, 'time/conditions_index.latte', [
            'user' => $_SESSION['user'],
            'conditions' => $conditions,
            'flash' => $this->getFlash()
        ]);
    }

    public function createCondition(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $groups = $this->timeService->getAllTimeGroups($tenantId);
        return $this->renderer->template($response, 'time/condition_edit.latte', [
            'user' => $_SESSION['user'],
            'condition' => null,
            'groups' => $groups,
            'isNew' => true
        ]);
    }

    public function editCondition(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $condition = $this->timeService->findTimeConditionById((int)$args['id'], $tenantId);
        $groups = $this->timeService->getAllTimeGroups($tenantId);
        return $this->renderer->template($response, 'time/condition_edit.latte', [
            'user' => $_SESSION['user'],
            'condition' => $condition,
            'groups' => $groups,
            'isNew' => false
        ]);
    }

    public function storeCondition(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $data = $request->getParsedBody();
        $this->timeService->saveTimeCondition([
            'id' => isset($data['id']) && $data['id'] !== '' ? (int)$data['id'] : null,
            'name' => $data['name'],
            'time_group_id' => (int)$data['time_group_id'],
            'destination_match' => $data['destination_match'],
            'destination_no_match' => $data['destination_no_match']
        ], $tenantId);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Time Condition saved successfully'];
        return $response->withHeader('Location', '/time-conditions')->withStatus(302);
    }

    public function deleteCondition(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $this->timeService->deleteTimeCondition((int)$args['id'], $tenantId);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Time Condition deleted successfully'];
        return $response->withHeader('Location', '/time-conditions')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
