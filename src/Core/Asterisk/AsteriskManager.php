<?php

namespace Jezebel\Core\Asterisk;

use Jezebel\Infrastructure\Config\Config;
use PAMI\Client\Impl\ClientImpl;
use PAMI\Message\Action\HangupAction;
use PAMI\Message\Action\RedirectAction;
use PAMI\Message\Action\OriginateAction;
use PAMI\Message\Action\ActionMessage;
use PAMI\Message\Response\ResponseMessage;
use RuntimeException;

class AsteriskManager
{
    private ?ClientImpl $client = null;

    public function __construct(
        private Config $config
    ) {
    }

    public function connect(): bool
    {
        if ($this->client !== null) {
            return true;
        }

        $ami = $this->config->get('asterisk.ami');
        $options = [
            'host' => $ami['host'],
            'port' => $ami['port'],
            'username' => $ami['username'],
            'secret' => $ami['secret'],
            'connect_timeout' => $ami['timeout'],
            'read_timeout' => $ami['timeout'] * 1000, // PAMI uses milliseconds for read_timeout
            'scheme' => 'tcp://',
            'log4php.properties' => [
                'appenders' => [
                    'default' => [
                        'class' => 'LoggerAppenderNull',
                    ],
                ],
                'rootLogger' => [
                    'appenders' => ['default'],
                ],
            ]
        ];

        try {
            $this->client = new ClientImpl($options);
            $this->client->open();
            return true;
        } catch (\Exception $e) {
            $this->client = null;
            // Log the full exception for debugging
            error_log("AMI Connection Error: " . $e->getMessage());
            error_log("AMI Options: " . json_encode(array_diff_key($options, ['secret' => 1])));
            throw new RuntimeException("Could not connect to AMI: " . $e->getMessage(), 0, $e);
        }
    }

    public function sendAction(ActionMessage $action): ResponseMessage
    {
        $this->connect();
        return $this->client->send($action);
    }

    public function disconnect(): void
    {
        if ($this->client) {
            $this->client->close();
            $this->client = null;
        }
    }

    public function getClient(): ClientImpl
    {
        $this->connect();
        return $this->client;
    }

    public function hangup(string $channel): ResponseMessage
    {
        return $this->sendAction(new HangupAction($channel));
    }

    public function transfer(string $channel, string $exten, string $context = 'from-internal'): ResponseMessage
    {
        return $this->sendAction(new RedirectAction($channel, $exten, $context, 1));
    }

    /**
     * Spy on a channel (Chanspy)
     * This originates a call to the spy's extension and connects it to ChanSpy
     */
    public function spy(string $spyExtension, string $targetChannel, string $options = 'q'): ResponseMessage
    {
        $action = new OriginateAction("PJSIP/$spyExtension");
        $action->setContext('from-internal');
        $action->setPriority('1');
        $action->setExtension('555'); // Use a special extension for ChanSpy if needed, or direct
        // Actually, we can use application directly if OriginateAction supports it, 
        // but PAMI's OriginateAction usually takes Extension/Context/Priority or Application/Data
        
        $action->setApplication('ChanSpy');
        $action->setData("$targetChannel,$options");
        
        return $this->sendAction($action);
    }

    public function __destruct()
    {
        $this->disconnect();
    }
}
