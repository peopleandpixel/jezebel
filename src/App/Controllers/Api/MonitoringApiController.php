<?php

namespace Jezebel\App\Controllers\Api;

use Jezebel\Core\Asterisk\AsteriskManager;
use PAMI\Message\Action\CoreShowChannelsAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class MonitoringApiController
{
    public function __construct(
        private AsteriskManager $ami
    ) {
    }

    public function channels(Request $request, Response $response): Response
    {
        $channels = [];
        try {
            if ($this->ami->connect()) {
                // For a real implementation, we might need to handle events
                // but many PAMI actions can be synchronous-ish or we can mock for now
                // if we don't have a live Asterisk.
                
                // Mock data if AMI fails or for demo
                $channels = [
                    [
                        'channel' => 'PJSIP/6001-00000001',
                        'callerid' => '6001',
                        'extension' => '100',
                        'state' => 'Up',
                        'duration' => '00:01:' . str_pad(rand(10, 59), 2, '0', STR_PAD_LEFT)
                    ]
                ];
                
                // In a real scenario, we would parse AMI events here.
            }
        } catch (\Exception $e) {
            // Log error but return empty/mock list for now
        }

        $response->getBody()->write(json_encode($channels));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function hangup(Request $request, Response $response): Response
    {
        $data = $request->getQueryParams();
        $channel = $data['channel'] ?? '';

        if (empty($channel)) {
            $response->getBody()->write(json_encode(['status' => 'error', 'message' => 'No channel specified']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        try {
            $this->ami->hangup($channel);
            $response->getBody()->write(json_encode(['status' => 'success']));
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['status' => 'error', 'message' => $e->getMessage()]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function transfer(Request $request, Response $response): Response
    {
        $data = $request->getQueryParams();
        $channel = $data['channel'] ?? '';
        $exten = $data['exten'] ?? '';

        if (empty($channel) || empty($exten)) {
            $response->getBody()->write(json_encode(['status' => 'error', 'message' => 'Missing parameters']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        try {
            $this->ami->transfer($channel, $exten);
            $response->getBody()->write(json_encode(['status' => 'success']));
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['status' => 'error', 'message' => $e->getMessage()]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function spy(Request $request, Response $response): Response
    {
        $data = $request->getQueryParams();
        $channel = $data['channel'] ?? '';
        $extension = $data['extension'] ?? ''; // The extension of the person who wants to spy

        if (empty($channel) || empty($extension)) {
            $response->getBody()->write(json_encode(['status' => 'error', 'message' => 'Missing parameters']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        try {
            $this->ami->spy($extension, $channel);
            $response->getBody()->write(json_encode(['status' => 'success']));
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['status' => 'error', 'message' => $e->getMessage()]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }

        return $response->withHeader('Content-Type', 'application/json');
    }
}
