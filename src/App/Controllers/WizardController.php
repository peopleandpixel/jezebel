<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class WizardController
{
    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'wizard/index.latte', [
            'user' => $_SESSION['user'] ?? null
        ]);
    }

    public function selection(Request $request, Response $response): Response
    {
        $choice = $request->getParsedBody()['choice'] ?? 'wizard';

        if ($choice === 'manual') {
            $this->completeWizard();
            return $response->withHeader('Location', '/dashboard')->withStatus(302);
        }

        return $response->withHeader('Location', '/wizard/step1')->withStatus(302);
    }

    public function step1(Request $request, Response $response): Response
    {
        // Trunk setup
        return $this->renderer->template($response, 'wizard/step1.latte', [
            'user' => $_SESSION['user'] ?? null
        ]);
    }

    public function step1Post(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $_SESSION['wizard_data']['trunk'] = $data;

        return $response->withHeader('Location', '/wizard/step2')->withStatus(302);
    }

    public function step2(Request $request, Response $response): Response
    {
        // Extensions
        return $this->renderer->template($response, 'wizard/step2.latte', [
            'user' => $_SESSION['user'] ?? null
        ]);
    }

    public function step2Post(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $_SESSION['wizard_data']['extensions'] = $data['extensions'] ?? [];

        return $response->withHeader('Location', '/wizard/step3')->withStatus(302);
    }

    public function step3(Request $request, Response $response): Response
    {
        // Voicemail
        return $this->renderer->template($response, 'wizard/step3.latte', [
            'user' => $_SESSION['user'] ?? null
        ]);
    }

    public function step3Post(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $_SESSION['wizard_data']['voicemail'] = $data;

        return $response->withHeader('Location', '/wizard/finish')->withStatus(302);
    }

    public function finish(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'wizard/finish.latte', [
            'user' => $_SESSION['user'] ?? null,
            'data' => $_SESSION['wizard_data'] ?? []
        ]);
    }

    public function process(Request $request, Response $response): Response
    {
        $data = $_SESSION['wizard_data'] ?? [];

        $this->saveConfiguration($data);
        $this->completeWizard();
        
        unset($_SESSION['wizard_data']);

        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    private function saveConfiguration(array $data): void
    {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $pjsipFile = $asteriskPath . 'pjsip.conf';
        $voicemailFile = $asteriskPath . 'voicemail.conf';

        $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
        if (!is_dir($mockDir)) {
            mkdir($mockDir, 0777, true);
        }

        if (!file_exists($pjsipFile)) {
            $pjsipFile = $mockDir . 'pjsip.conf';
        }
        if (!file_exists($voicemailFile)) {
            $voicemailFile = $mockDir . 'voicemail.conf';
            if (!file_exists($voicemailFile)) {
                file_put_contents($voicemailFile, "[general]\nformat=wav49|gsm|wav\nserveremail=asterisk\n\n[default]\n");
            }
        }

        // Save Trunk
        if (isset($data['trunk'])) {
            $trunk = $data['trunk'];
            $name = $trunk['name'];
            $host = $trunk['host'];
            $username = $trunk['username'];
            $password = $trunk['password'];

            $this->asteriskConfig->load($pjsipFile);
            
            $this->asteriskConfig->setSection($name . "-reg#1", [
                'type' => 'registration',
                'outbound_auth' => $name . "-auth",
                'server_uri' => "sip:$host",
                'client_uri' => "sip:$username@$host",
                'contact_user' => $username,
                'retry_interval' => '60'
            ]);

            $this->asteriskConfig->setSection($name . "-auth#1", [
                'type' => 'auth',
                'auth_type' => 'userpass',
                'password' => $password,
                'username' => $username
            ]);

            $this->asteriskConfig->setSection($name . "#1", [
                'type' => 'aor',
                'contact' => "sip:$host"
            ]);

            $this->asteriskConfig->setSection($name . "#2", [
                'type' => 'endpoint',
                'context' => 'from-trunk',
                'disallow' => 'all',
                'allow' => 'ulaw,alaw',
                'outbound_auth' => $name . "-auth",
                'aors' => $name,
                'direct_media' => 'no'
            ]);

            $this->asteriskConfig->setSection($name . "#3", [
                'type' => 'identify',
                'endpoint' => $name,
                'match' => $host
            ]);

            $this->asteriskConfig->save($pjsipFile);
        }

        // Save Extensions
        if (isset($data['extensions'])) {
            $this->asteriskConfig->load($pjsipFile);
            foreach ($data['extensions'] as $ext) {
                if (empty($ext['number'])) continue;
                $number = $ext['number'];
                $password = $ext['password'];

                $this->asteriskConfig->setSection($number . "#1", [
                    'type' => 'aor',
                    'max_contacts' => '1',
                    'remove_existing' => 'yes'
                ]);

                $this->asteriskConfig->setSection($number . "-auth#1", [
                    'type' => 'auth',
                    'auth_type' => 'userpass',
                    'password' => $password,
                    'username' => $number
                ]);

                $this->asteriskConfig->setSection($number . "#2", [
                    'type' => 'endpoint',
                    'context' => 'from-internal',
                    'disallow' => 'all',
                    'allow' => 'ulaw,alaw',
                    'auth' => $number . "-auth",
                    'aors' => $number,
                    'direct_media' => 'no'
                ]);
            }
            $this->asteriskConfig->save($pjsipFile);
        }

        // Save Voicemail
        if (isset($data['voicemail'])) {
            $vm = $data['voicemail'];
            if (!empty($vm['mailbox'])) {
                $this->asteriskConfig->load($voicemailFile);
                $context = $vm['context'] ?? 'default';
                $section = $this->asteriskConfig->getSection($context) ?? [];
                $section[$vm['mailbox']] = "{$vm['password']},{$vm['name']},{$vm['email']}";
                $this->asteriskConfig->setSection($context, $section);
                $this->asteriskConfig->save($voicemailFile);
            }
        }
    }

    private function completeWizard(): void
    {
        $settings = $this->configService->getSettings();
        $settings['app']['wizard_completed'] = true;
        $this->configService->saveSettings($settings);
    }
}
