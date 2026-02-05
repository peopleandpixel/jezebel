<?php

namespace Jezebel\Infrastructure\WebSocket;

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Jezebel\Core\Asterisk\AsteriskManager;
use PAMI\Message\Event\EventMessage;
use PAMI\Listener\IEventListener;
use SplObjectStorage;

class AmiEventBroadcaster implements MessageComponentInterface, IEventListener
{
    protected SplObjectStorage $clients;

    public function __construct(
        private AsteriskManager $ami
    ) {
        $this->clients = new SplObjectStorage;
    }

    public function onOpen(ConnectionInterface $conn): void
    {
        $this->clients->attach($conn);
        echo "New connection! ({$conn->resourceId})\n";
    }

    public function onMessage(ConnectionInterface $from, $msg): void
    {
        // We don't necessarily need to handle messages from clients for this task,
        // but we could implement some filtering or subscription logic here.
    }

    public function onClose(ConnectionInterface $conn): void
    {
        $this->clients->detach($conn);
        echo "Connection {$conn->resourceId} has disconnected\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e): void
    {
        echo "An error has occurred: {$e->getMessage()}\n";
        $conn->close();
    }

    /**
     * Handle events from PAMI (AMI)
     */
    public function handle(EventMessage $event): void
    {
        $eventData = [
            'event' => $event->getName(),
            'keys' => $event->getKeys(),
            'content' => $event->getContent(),
        ];

        $json = json_encode($eventData);

        foreach ($this->clients as $client) {
            $client->send($json);
        }
    }
}
