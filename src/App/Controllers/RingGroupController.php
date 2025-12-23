<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\RingGroupService;
use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Core\Asterisk\AsteriskManager;
use PAMI\Message\Action\ReloadAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class RingGroupController
{
    private string $extensionsFile;

    public function __construct(
        private RingGroupService $ringGroupService,
        private TemplateRenderer $renderer,
        private ConfigService $configService,
        private AsteriskConfig $asteriskConfig,
        private AsteriskManager $asteriskManager
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->extensionsFile = $asteriskPath . 'extensions.conf';
        
        if (!file_exists($this->extensionsFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            $this->extensionsFile = $mockDir . 'extensions.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $groups = $this->ringGroupService->getAll($tenantId);
        return $this->renderer->template($response, 'ring_groups/index.latte', [
            'user' => $_SESSION['user'],
            'groups' => $groups,
            'flash' => $this->getFlash()
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'ring_groups/edit.latte', [
            'user' => $_SESSION['user'],
            'group' => null,
            'isNew' => true
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $group = $this->ringGroupService->findById((int)$args['id'], $tenantId);
        if (!$group) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ring Group not found'];
            return $response->withHeader('Location', '/ring-groups')->withStatus(302);
        }

        return $this->renderer->template($response, 'ring_groups/edit.latte', [
            'user' => $_SESSION['user'],
            'group' => $group,
            'isNew' => false
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $data = $request->getParsedBody();
        $id = $this->ringGroupService->save([
            'id' => isset($data['id']) && $data['id'] !== '' ? (int)$data['id'] : null,
            'name' => $data['name'],
            'extension' => $data['extension'],
            'strategy' => $data['strategy'],
            'members' => $data['members'],
            'timeout' => (int)$data['timeout'],
            'description' => $data['description']
        ], $tenantId);

        // Update extensions.conf
        $this->updateDialplan($tenantId);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ring Group saved successfully'];
        return $response->withHeader('Location', '/ring-groups')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $this->ringGroupService->delete((int)$args['id'], $tenantId);
        $this->updateDialplan($tenantId);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ring Group deleted successfully'];
        return $response->withHeader('Location', '/ring-groups')->withStatus(302);
    }

    private function updateDialplan(?int $tenantId = null): void
    {
        $groups = $this->ringGroupService->getAll($tenantId);
        $this->asteriskConfig->load($this->extensionsFile);
        
        $sectionData = ['exten' => []];
        foreach ($groups as $group) {
            $exten = $group['extension'];
            $timeout = $group['timeout'];
            $members = explode(',', $group['members']);
            $dialString = "";
            
            foreach ($members as $member) {
                $member = trim($member);
                if (empty($member)) continue;
                if (!empty($dialString)) $dialString .= "&";
                $dialString .= "PJSIP/$member";
            }
            
            if (!empty($dialString)) {
                $sectionData['exten'][] = "$exten,1,NoOp(Ring Group: " . $group['name'] . ")";
                $sectionData['exten'][] = "$exten,n,Dial($dialString,$timeout)";
                $sectionData['exten'][] = "$exten,n,Hangup()";
            }
        }
        
        $this->asteriskConfig->setSection('ring-groups', $sectionData);
        $this->asteriskConfig->save($this->extensionsFile);

        try {
            $this->asteriskManager->sendAction(new ReloadAction('dialplan'));
        } catch (\Exception $e) {
        }
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
