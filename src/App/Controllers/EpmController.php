<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\EPM\ProvisioningEngine;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class EpmController
{
    public function __construct(
        private readonly PDO $db,
        private readonly TemplateRenderer $renderer,
        private readonly ProvisioningEngine $provisioningEngine
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $stmt = $this->db->query("
            SELECT d.*, m.name as model_name, b.name as brand_name
            FROM epm_devices d
            JOIN epm_templates t ON d.template_id = t.id
            JOIN epm_models m ON t.model_id = m.id
            JOIN epm_brands b ON m.brand_id = b.id
        ");
        $devices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->renderer->template($response, 'epm/index.latte', [
            'devices' => $devices
        ]);
    }

    public function provision(Request $request, Response $response, array $args): Response
    {
        $mac = $args['mac'];
        $content = $this->provisioningEngine->provision($mac);

        if ($content === null) {
            return $response->withStatus(404);
        }

        $response->getBody()->write($content);
        return $response->withHeader('Content-Type', 'text/plain');
    }

    public function templates(Request $request, Response $response): Response
    {
        $stmt = $this->db->query("
            SELECT t.*, m.name as model_name, b.name as brand_name
            FROM epm_templates t
            JOIN epm_models m ON t.model_id = m.id
            JOIN epm_brands b ON m.brand_id = b.id
        ");
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->renderer->template($response, 'epm/templates.latte', [
            'templates' => $templates
        ]);
    }

    public function createDevice(Request $request, Response $response): Response
    {
        $stmt = $this->db->query("
            SELECT t.id, t.name, m.name as model_name, b.name as brand_name
            FROM epm_templates t
            JOIN epm_models m ON t.model_id = m.id
            JOIN epm_brands b ON m.brand_id = b.id
        ");
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->renderer->template($response, 'epm/device_edit.latte', [
            'templates' => $templates,
            'device' => null
        ]);
    }

    public function storeDevice(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $mac = strtolower(preg_replace('/[^a-fA-F0-9]/', '', $data['mac']));
        
        $stmt = $this->db->prepare("INSERT INTO epm_devices (mac, template_id, extension) VALUES (?, ?, ?)");
        $stmt->execute([$mac, $data['template_id'], $data['extension']]);

        return $response->withHeader('Location', '/epm')->withStatus(302);
    }
    
    public function dhcpConfig(Request $request, Response $response): Response
    {
        $serverIp = $_SERVER['SERVER_ADDR'] ?? '192.168.1.1';
        return $this->renderer->template($response, 'epm/dhcp.latte', [
            'server_ip' => $serverIp
        ]);
    }
}
