<?php

namespace Jezebel\Core\Maintenance;

class CertificateService
{
    private string $certDir = '/etc/letsencrypt/live';

    public function getCertificates(): array
    {
        $certs = [];
        if (is_dir($this->certDir)) {
            $dirs = array_filter(glob($this->certDir . '/*'), 'is_dir');
            foreach ($dirs as $dir) {
                $domain = basename($dir);
                $certFile = $dir . '/cert.pem';
                if (file_exists($certFile)) {
                    $certData = openssl_x509_parse(file_get_contents($certFile));
                    $certs[] = [
                        'domain' => $domain,
                        'expires' => date('Y-m-d H:i:s', $certData['validTo_time_t']),
                        'issuer' => $certData['issuer']['O'] ?? 'Unknown'
                    ];
                }
            }
        } else {
            // Mock data
            $certs = [
                ['domain' => 'pbx.example.com', 'expires' => date('Y-m-d H:i:s', strtotime('+60 days')), 'issuer' => "Let's Encrypt"],
            ];
        }
        return $certs;
    }

    public function requestCertificate(string $domain, string $email): void
    {
        // In reality: certbot certonly --webroot -w /var/www/html -d $domain --email $email --agree-tos -n
        // exec("certbot certonly ...");
    }

    public function renewCertificates(): void
    {
        // exec("certbot renew");
    }
}
