<?php

namespace Jezebel\Core\EPM;

use Latte\Engine;
use PDO;

class ProvisioningEngine
{
    public function __construct(
        private readonly Engine $engine,
        private readonly PDO $db
    ) {
    }

    public function provision(string $mac): ?string
    {
        // Normalize MAC
        $mac = strtolower(preg_replace('/[^a-fA-F0-9]/', '', $mac));
        
        $stmt = $this->db->prepare("
            SELECT d.*, t.content, t.filename_pattern, m.name as model_name, b.name as brand_name
            FROM epm_devices d
            JOIN epm_templates t ON d.template_id = t.id
            JOIN epm_models m ON t.model_id = m.id
            JOIN epm_brands b ON m.brand_id = b.id
            WHERE d.mac = ?
        ");
        $stmt->execute([$mac]);
        $device = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$device) {
            return null;
        }

        // Fetch extension details from Asterisk config or DB
        // For now, let's assume we pass basic info. 
        // In a real scenario, we'd fetch SIP credentials.
        
        $data = [
            'mac' => $device['mac'],
            'extension' => $device['extension'],
            'display_name' => $device['extension'], // Simplification
            'server_ip' => $_SERVER['SERVER_ADDR'] ?? '127.0.0.1',
            'brand' => $device['brand_name'],
            'model' => $device['model_name'],
        ];

        $latte = new Engine();
        $latte->setLoader(new \Latte\Loaders\StringLoader());
        return $latte->renderToString($device['content'], $data);
    }

    public function getTemplateByMac(string $mac): ?array
    {
        $mac = strtolower(preg_replace('/[^a-fA-F0-9]/', '', $mac));
        $stmt = $this->db->prepare("
            SELECT t.* FROM epm_templates t
            JOIN epm_devices d ON d.template_id = t.id
            WHERE d.mac = ?
        ");
        $stmt->execute([$mac]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
