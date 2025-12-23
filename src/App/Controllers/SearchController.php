<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class SearchController
{
    public function __construct(
        private ConfigService $configService,
        private AsteriskConfig $asteriskConfig
    ) {}

    public function search(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = strtolower($params['q'] ?? '');

        if (empty($query)) {
            $response->getBody()->write(json_encode([]));
            return $response->withHeader('Content-Type', 'application/json');
        }

        $results = [];

        // Search Extensions
        $pjsip = $this->asteriskConfig->readConfig('pjsip.conf');
        foreach ($pjsip as $section) {
            if (isset($section['auth_type']) && $section['auth_type'] === 'userpass') {
                $name = $section['_name'];
                if (str_contains(strtolower($name), $query)) {
                    $results[] = [
                        'title' => "Extension: $name",
                        'url' => "/extensions/edit/$name",
                        'type' => 'Extension'
                    ];
                }
            }
        }

        // Search Trunks
        foreach ($pjsip as $section) {
            if (isset($section['type']) && $section['type'] === 'registration') {
                $name = $section['_name'];
                if (str_contains(strtolower($name), $query)) {
                    $results[] = [
                        'title' => "Trunk: $name",
                        'url' => "/trunks/edit/$name",
                        'type' => 'Trunk'
                    ];
                }
            }
        }

        // Search Navigation/Pages
        $pages = [
            ['title' => 'Dashboard', 'url' => '/dashboard'],
            ['title' => 'Extensions', 'url' => '/extensions'],
            ['title' => 'Trunks', 'url' => '/trunks'],
            ['title' => 'Inbound Routes', 'url' => '/inbound'],
            ['title' => 'Outbound Routes', 'url' => '/outbound'],
            ['title' => 'Voicemail', 'url' => '/voicemail'],
            ['title' => 'IVR Builder', 'url' => '/ivrs'],
            ['title' => 'Ring Groups', 'url' => '/ring-groups'],
            ['title' => 'Call Queues', 'url' => '/queues'],
            ['title' => 'Time Conditions', 'url' => '/time-conditions'],
            ['title' => 'Conferences', 'url' => '/conferences'],
            ['title' => 'Music on Hold', 'url' => '/moh'],
            ['title' => 'Call Recordings', 'url' => '/recordings'],
            ['title' => 'Fax-to-Email', 'url' => '/fax'],
            ['title' => 'API Webhooks', 'url' => '/webhooks'],
            ['title' => 'Blacklist', 'url' => '/blacklist'],
            ['title' => 'Endpoint Manager', 'url' => '/epm'],
            ['title' => 'Dialplan Visualizer', 'url' => '/dialplan'],
            ['title' => 'PJSIP Settings', 'url' => '/pjsip-settings'],
            ['title' => 'CDR Viewer', 'url' => '/cdr'],
            ['title' => 'System Settings', 'url' => '/config'],
            ['title' => 'Backup & Maintenance', 'url' => '/maintenance/backup'],
        ];

        foreach ($pages as $page) {
            if (str_contains(strtolower($page['title']), $query)) {
                $results[] = [
                    'title' => $page['title'],
                    'url' => $page['url'],
                    'type' => 'Page'
                ];
            }
        }

        $response->getBody()->write(json_encode($results));
        return $response->withHeader('Content-Type', 'application/json');
    }
}
