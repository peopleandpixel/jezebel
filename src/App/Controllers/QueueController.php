<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Core\Asterisk\AsteriskManager;
use PAMI\Message\Action\ReloadAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class QueueController
{
    private string $queuesFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig,
        private AsteriskManager $asteriskManager
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->queuesFile = $asteriskPath . 'queues.conf';
        
        if (!file_exists($this->queuesFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            $this->queuesFile = $mockDir . 'queues.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->queuesFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        $queues = [];
        foreach ($sections as $key => $section) {
            if ($section['_name'] === 'general' || $section['_name'] === 'default') continue;
            
            $data = $this->asteriskConfig->getSectionByKey($key);
            $queues[] = [
                'name' => $section['_name'],
                'strategy' => $data['strategy'] ?? 'ringall',
                'timeout' => $data['timeout'] ?? '15',
            ];
        }

        return $this->renderer->template($response, 'queues/index.latte', [
            'user' => $_SESSION['user'],
            'queues' => $queues,
            'flash' => $this->getFlash()
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'queues/edit.latte', [
            'user' => $_SESSION['user'],
            'queue' => null,
            'isNew' => true
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->queuesFile);
        $queue = $this->asteriskConfig->getSection($name);

        if (!$queue) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => "Queue $name not found!"];
            return $response->withHeader('Location', '/queues')->withStatus(302);
        }

        return $this->renderer->template($response, 'queues/edit.latte', [
            'user' => $_SESSION['user'],
            'queue' => array_merge(['name' => $name], $queue),
            'isNew' => false
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $name = $data['name'];
        
        $this->asteriskConfig->load($this->queuesFile);
        
        $queueData = [
            'strategy' => $data['strategy'],
            'timeout' => $data['timeout'],
            'retry' => $data['retry'] ?? '5',
            'wrapuptime' => $data['wrapuptime'] ?? '0',
            'maxlen' => $data['maxlen'] ?? '0',
            'announce-frequency' => $data['announce-frequency'] ?? '0',
            'periodic-announce-frequency' => $data['periodic-announce-frequency'] ?? '0',
        ];

        // Members
        if (!empty($data['members'])) {
            $members = explode(',', $data['members']);
            $queueData['member'] = [];
            foreach ($members as $member) {
                $member = trim($member);
                if (!empty($member)) {
                    $queueData['member'][] = "PJSIP/$member";
                }
            }
        }

        $this->asteriskConfig->setSection($name, $queueData);
        $this->asteriskConfig->save($this->queuesFile);

        try {
            $this->asteriskManager->sendAction(new ReloadAction('queues'));
        } catch (\Exception $e) {
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Queue $name saved successfully!"];
        return $response->withHeader('Location', '/queues')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->queuesFile);
        $this->asteriskConfig->removeSection($name);
        $this->asteriskConfig->save($this->queuesFile);

        try {
            $this->asteriskManager->sendAction(new ReloadAction('queues'));
        } catch (\Exception $e) {
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Queue $name deleted successfully!"];
        return $response->withHeader('Location', '/queues')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
