<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Core\Asterisk\AsteriskManager;
use PAMI\Message\Action\ReloadAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class MoHController
{
    private string $mohFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig,
        private AsteriskManager $asteriskManager
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->mohFile = $asteriskPath . 'musiconhold.conf';
        
        if (!file_exists($this->mohFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            $this->mohFile = $mockDir . 'musiconhold.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->mohFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        $mohClasses = [];
        foreach ($sections as $key => $section) {
            if ($section['_name'] === 'general') continue;
            
            $data = $this->asteriskConfig->getSectionByKey($key);
            $mohClasses[] = [
                'name' => $section['_name'],
                'mode' => $data['mode'] ?? 'files',
                'directory' => $data['directory'] ?? '',
            ];
        }

        return $this->renderer->template($response, 'moh/index.latte', [
            'user' => $_SESSION['user'],
            'mohClasses' => $mohClasses,
            'flash' => $this->getFlash()
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'moh/edit.latte', [
            'user' => $_SESSION['user'],
            'moh' => null,
            'isNew' => true
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->mohFile);
        $moh = $this->asteriskConfig->getSection($name);

        if (!$moh) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => "MoH Class $name not found!"];
            return $response->withHeader('Location', '/moh')->withStatus(302);
        }

        return $this->renderer->template($response, 'moh/edit.latte', [
            'user' => $_SESSION['user'],
            'moh' => array_merge(['name' => $name], $moh),
            'isNew' => false
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $name = $data['name'];
        
        $this->asteriskConfig->load($this->mohFile);
        
        $this->asteriskConfig->setSection($name, [
            'mode' => $data['mode'],
            'directory' => $data['directory'],
            'sort' => $data['sort'] ?? 'alpha',
        ]);

        $this->asteriskConfig->save($this->mohFile);

        try {
            $this->asteriskManager->sendAction(new ReloadAction('musiconhold'));
        } catch (\Exception $e) {
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "MoH Class $name saved successfully!"];
        return $response->withHeader('Location', '/moh')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->mohFile);
        $this->asteriskConfig->removeSection($name);
        $this->asteriskConfig->save($this->mohFile);

        try {
            $this->asteriskManager->sendAction(new ReloadAction('musiconhold'));
        } catch (\Exception $e) {
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "MoH Class $name deleted successfully!"];
        return $response->withHeader('Location', '/moh')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
