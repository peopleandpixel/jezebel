<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\CDR\CDRService;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Security\JwtService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class UCPController
{
    private string $pjsipFile;
    private string $voicemailFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig,
        private AsteriskManager $ami,
        private CDRService $cdrService,
        private JwtService $jwtService
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->pjsipFile = $asteriskPath . 'pjsip.conf';
        $this->voicemailFile = $asteriskPath . 'voicemail.conf';
        
        // Mocking for development environment if files don't exist
        $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
        if (!is_dir($mockDir)) {
            mkdir($mockDir, 0777, true);
        }
        
        if (!file_exists($this->pjsipFile)) {
            $this->pjsipFile = $mockDir . 'pjsip.conf';
        }
        if (!file_exists($this->voicemailFile)) {
            $this->voicemailFile = $mockDir . 'voicemail.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $user = $_SESSION['user'];
        $extension = $user['extension'];

        if (!$extension) {
            return $this->renderer->template($response, 'ucp/no_extension.latte', [
                'user' => $user
            ]);
        }

        $token = $this->jwtService->generateToken([
            'uid' => $user['id'],
            'ext' => $extension,
            'role' => $user['role'] ?? 'user'
        ], 300); // 5 minute token

        return $this->renderer->template($response, 'ucp/dashboard.latte', [
            'user' => $user,
            'extension' => $extension,
            'recent_calls' => $this->cdrService->getAll(10, 0, 'calldate', 'DESC', ['search' => $extension]),
            'webrtc_config' => [
                'wss_url' => $this->configService->getSettings()['asterisk']['wss_url'] ?? 'wss://localhost:8089/ws',
                'domain' => $this->configService->getSettings()['asterisk']['domain'] ?? 'localhost',
                'extension' => $extension,
                'password' => 'pass123', // In reality, fetch from pjsip.conf
                'token' => $token
            ]
        ]);
    }

    public function cdr(Request $request, Response $response): Response
    {
        $user = $_SESSION['user'];
        $extension = $user['extension'];
        
        $params = $request->getQueryParams();
        $page = isset($params['page']) ? (int)$params['page'] : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $filters = ['search' => $extension];
        $cdrs = $this->cdrService->getAll($limit, $offset, 'calldate', 'DESC', $filters);
        $total = $this->cdrService->count($filters);

        return $this->renderer->template($response, 'ucp/cdr.latte', [
            'user' => $user,
            'cdrs' => $cdrs,
            'page' => $page,
            'totalPages' => ceil($total / $limit)
        ]);
    }

    public function voicemail(Request $request, Response $response): Response
    {
        $user = $_SESSION['user'];
        $extension = $user['extension'];
        
        $this->asteriskConfig->load($this->voicemailFile);
        $sections = $this->asteriskConfig->getSections();
        
        $voicemail = null;
        foreach ($sections as $context => $data) {
            if (isset($data[$extension])) {
                $parts = explode(',', $data[$extension]);
                $voicemail = [
                    'mailbox' => $extension,
                    'context' => $context,
                    'password' => $parts[0] ?? '',
                    'name' => $parts[1] ?? '',
                    'email' => $parts[2] ?? ''
                ];
                break;
            }
        }

        return $this->renderer->template($response, 'ucp/voicemail.latte', [
            'user' => $user,
            'voicemail' => $voicemail
        ]);
    }

    public function settings(Request $request, Response $response): Response
    {
        $user = $_SESSION['user'];
        $extension = $user['extension'];
        
        $this->asteriskConfig->load($this->pjsipFile);
        $data = $this->asteriskConfig->getSection($extension);

        return $this->renderer->template($response, 'ucp/settings.latte', [
            'user' => $user,
            'extension_data' => $data
        ]);
    }
}
