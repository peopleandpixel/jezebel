<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class VoicemailController
{
    private string $voicemailFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->voicemailFile = $asteriskPath . 'voicemail.conf';
        
        if (!file_exists($this->voicemailFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            if (!is_dir($mockDir)) {
                mkdir($mockDir, 0777, true);
            }
            $this->voicemailFile = $mockDir . 'voicemail.conf';
            if (!file_exists($this->voicemailFile)) {
                file_put_contents($this->voicemailFile, "[general]\nformat=wav49|gsm|wav\nserveremail=asterisk\n\n[default]\n6001 => 1234,Example User,user@example.com\n");
            }
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->voicemailFile);
        $sections = $this->asteriskConfig->getSections();
        
        $voicemails = [];
        foreach ($sections as $context => $data) {
            if ($context === 'general' || $context === 'zonemessages') continue;
            
            foreach ($data as $mailbox => $value) {
                // value is "password,name,email,..."
                $parts = explode(',', $value);
                $voicemails[] = [
                    'mailbox' => $mailbox,
                    'context' => $context,
                    'password' => $parts[0] ?? '',
                    'name' => $parts[1] ?? '',
                    'email' => $parts[2] ?? ''
                ];
            }
        }

        return $this->renderer->template($response, 'voicemail/index.latte', [
            'user' => $_SESSION['user'],
            'voicemails' => $voicemails,
            'flash' => $this->getFlash()
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'voicemail/edit.latte', [
            'user' => $_SESSION['user'],
            'voicemail' => null,
            'isNew' => true
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $mailbox = $data['mailbox'];
        $context = $data['context'] ?? 'default';
        $password = $data['password'];
        $name = $data['name'];
        $email = $data['email'];

        $this->asteriskConfig->load($this->voicemailFile);
        $section = $this->asteriskConfig->getSection($context) ?? [];
        
        $section[$mailbox] = "$password,$name,$email";
        
        $this->asteriskConfig->setSection($context, $section);
        $this->asteriskConfig->save($this->voicemailFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Voicemail for $mailbox created successfully!"];
        return $response->withHeader('Location', '/voicemail')->withStatus(302);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $mailbox = $args['mailbox'];
        $this->asteriskConfig->load($this->voicemailFile);
        $sections = $this->asteriskConfig->getSections();
        
        $voicemail = null;
        foreach ($sections as $context => $data) {
            if (isset($data[$mailbox])) {
                $parts = explode(',', $data[$mailbox]);
                $voicemail = [
                    'mailbox' => $mailbox,
                    'context' => $context,
                    'password' => $parts[0] ?? '',
                    'name' => $parts[1] ?? '',
                    'email' => $parts[2] ?? ''
                ];
                break;
            }
        }

        if (!$voicemail) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => "Voicemail $mailbox not found!"];
            return $response->withHeader('Location', '/voicemail')->withStatus(302);
        }

        return $this->renderer->template($response, 'voicemail/edit.latte', [
            'user' => $_SESSION['user'],
            'voicemail' => $voicemail,
            'isNew' => false
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        return $this->store($request, $response);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $mailbox = $args['mailbox'];
        $this->asteriskConfig->load($this->voicemailFile);
        $sections = $this->asteriskConfig->getSections();
        
        foreach ($sections as $context => $data) {
            if (isset($data[$mailbox])) {
                unset($data[$mailbox]);
                $this->asteriskConfig->setSection($context, $data);
                break;
            }
        }
        
        $this->asteriskConfig->save($this->voicemailFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Voicemail $mailbox deleted successfully!"];
        return $response->withHeader('Location', '/voicemail')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
