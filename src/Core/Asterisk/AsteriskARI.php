<?php

namespace Jezebel\Core\Asterisk;

use Jezebel\Infrastructure\Config\Config;
use RuntimeException;

class AsteriskARI
{
    private string $baseUrl;
    private string $username;
    private string $password;

    public function __construct(
        private Config $config
    ) {
        $ari = $this->config->get('asterisk.ari');
        $protocol = $ari['protocol'] ?? 'http';
        $this->baseUrl = sprintf('%s://%s:%s/ari', $protocol, $ari['host'], $ari['port']);
        $this->username = $ari['username'];
        $this->password = $ari['password'];
    }

    public function request(string $method, string $path, array $params = []): array
    {
        $url = $this->baseUrl . $path;
        if (!empty($params) && $method === 'GET') {
            $url .= '?' . http_build_query($params);
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $this->username . ":" . $this->password);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if ($method !== 'GET' && !empty($params)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException("ARI Request Error: " . $error);
        }

        curl_close($ch);

        if ($httpCode >= 400) {
            throw new RuntimeException("ARI Request Failed with HTTP $httpCode: $response");
        }

        return json_decode($response, true) ?: [];
    }

    public function getChannels(): array
    {
        return $this->request('GET', '/channels');
    }

    public function getEndpoints(): array
    {
        return $this->request('GET', '/endpoints');
    }

    public function getApplications(): array
    {
        return $this->request('GET', '/applications');
    }
}
