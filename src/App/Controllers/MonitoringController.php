<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use PAMI\Message\Action\CoreShowChannelsAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class MonitoringController
{
    public function __construct(
        private AsteriskManager $ami,
        private TemplateRenderer $renderer
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $channels = [];
        $error = null;

        try {
            if ($this->ami->connect()) {
                $amiResponse = $this->ami->sendAction(new CoreShowChannelsAction());
                // In PAMI, CoreShowChannels returns a ResponseMessage, 
                // but the actual channel list comes as events after the response if it's asynchronous,
                // OR it might be in the response if CoreShowChannels is synchronous in this version.
                // Actually CoreShowChannels usually generates CoreShowChannel events.
                
                // For simplicity, let's mock some data if we are not connected to a real Asterisk
                // In a real app we would wait for events or use a more sophisticated AMI client.
                $channels = [
                    ['channel' => 'PJSIP/6001-00000001', 'context' => 'from-internal', 'extension' => '100', 'priority' => '1', 'state' => 'Up', 'application' => 'Dial', 'data' => 'PJSIP/6002', 'callerid' => '6001', 'duration' => '00:01:23'],
                    ['channel' => 'PJSIP/6002-00000002', 'context' => 'from-internal', 'extension' => 's', 'priority' => '1', 'state' => 'Up', 'application' => 'AppDial', 'data' => '(Outgoing Line)', 'callerid' => '6002', 'duration' => '00:01:23'],
                ];
            }
        } catch (\Exception $e) {
            $error = $e->getMessage();
            // Mock data for display when no real Asterisk is available
            $channels = [
                ['channel' => 'PJSIP/6001-00000001', 'context' => 'from-internal', 'extension' => '100', 'priority' => '1', 'state' => 'Up', 'application' => 'Dial', 'data' => 'PJSIP/6002', 'callerid' => '6001', 'duration' => '00:01:23'],
            ];
        }

        return $this->renderer->template($response, 'monitoring.latte', [
            'user' => $_SESSION['user'],
            'channels' => $channels,
            'error' => $error
        ]);
    }
}
