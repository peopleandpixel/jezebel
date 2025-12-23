<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Core\Asterisk\AsteriskManager;
use PAMI\Message\Action\ReloadAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class PJSIPSettingsController
{
    private string $pjsipFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig,
        private AsteriskManager $asteriskManager
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->pjsipFile = $asteriskPath . 'pjsip.conf';
        
        if (!file_exists($this->pjsipFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            $this->pjsipFile = $mockDir . 'pjsip.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        $transports = [];
        foreach ($sections as $key => $section) {
            $data = $this->asteriskConfig->getSectionByKey($key);
            if (isset($data['type']) && $data['type'] === 'transport') {
                $transports[] = array_merge(['name' => $section['_name']], $data);
            }
        }

        return $this->renderer->template($response, 'pjsip/index.latte', [
            'user' => $_SESSION['user'],
            'transports' => $transports,
            'flash' => $this->getFlash()
        ]);
    }

    public function createTransport(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'pjsip/transport_edit.latte', [
            'user' => $_SESSION['user'],
            'transport' => null,
            'isNew' => true
        ]);
    }

    public function editTransport(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->pjsipFile);
        $transport = $this->asteriskConfig->getSection($name);

        if (!$transport) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => "Transport $name not found!"];
            return $response->withHeader('Location', '/pjsip-settings')->withStatus(302);
        }

        return $this->renderer->template($response, 'pjsip/transport_edit.latte', [
            'user' => $_SESSION['user'],
            'transport' => array_merge(['name' => $name], $transport),
            'isNew' => false
        ]);
    }

    public function storeTransport(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $name = $data['name'];
        
        $this->asteriskConfig->load($this->pjsipFile);
        
        $this->asteriskConfig->setSection($name, [
            'type' => 'transport',
            'protocol' => $data['protocol'],
            'bind' => $data['bind'],
            'allow_reload' => $data['allow_reload'] ?? 'yes',
        ]);

        $this->asteriskConfig->save($this->pjsipFile);

        try {
            $this->asteriskManager->sendAction(new ReloadAction('pjsip'));
        } catch (\Exception $e) {
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Transport $name saved successfully!"];
        return $response->withHeader('Location', '/pjsip-settings')->withStatus(302);
    }

    public function deleteTransport(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->pjsipFile);
        $this->asteriskConfig->removeSection($name);
        $this->asteriskConfig->save($this->pjsipFile);

        try {
            $this->asteriskManager->sendAction(new ReloadAction('pjsip'));
        } catch (\Exception $e) {
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Transport $name deleted successfully!"];
        return $response->withHeader('Location', '/pjsip-settings')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
