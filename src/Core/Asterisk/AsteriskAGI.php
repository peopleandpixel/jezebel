<?php

namespace Jezebel\Core\Asterisk;

class AsteriskAGI
{
    private $in;
    private $out;
    public array $request = [];

    public function __construct($in = STDIN, $out = STDOUT)
    {
        $this->in = $in;
        $this->out = $out;
        $this->readRequest();
    }

    private function readRequest(): void
    {
        while ($line = fgets($this->in)) {
            $line = trim($line);
            if ($line === '') {
                break;
            }
            if (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $this->request[trim($key)] = trim($value);
            }
        }
    }

    public function execute(string $command): array
    {
        fwrite($this->out, $command . "\n");
        fflush($this->out);

        $response = fgets($this->in);
        if ($response === false) {
            return ['code' => -1, 'result' => '', 'data' => ''];
        }

        return $this->parseResponse($response);
    }

    private function parseResponse(string $response): array
    {
        $response = trim($response);
        $result = ['code' => -1, 'result' => '', 'data' => ''];

        if (preg_match('/^(\d{3})\s+result=(-?\d+)\s*(?:\((.*)\))?/', $response, $matches)) {
            $result['code'] = (int)$matches[1];
            $result['result'] = $matches[2];
            $result['data'] = $matches[3] ?? '';
        }

        return $result;
    }

    public function answer(): array
    {
        return $this->execute("ANSWER");
    }

    public function hangup(): array
    {
        return $this->execute("HANGUP");
    }

    public function streamFile(string $filename, string $escapeDigits = ""): array
    {
        return $this->execute("STREAM FILE \"$filename\" \"$escapeDigits\"");
    }

    public function sayDigits(string $digits, string $escapeDigits = ""): array
    {
        return $this->execute("SAY DIGITS \"$digits\" \"$escapeDigits\"");
    }

    public function verbose(string $message, int $level = 1): array
    {
        return $this->execute("VERBOSE \"$message\" $level");
    }

    public function setVariable(string $name, string $value): array
    {
        return $this->execute("SET VARIABLE $name \"$value\"");
    }

    public function getVariable(string $name): string
    {
        $response = $this->execute("GET VARIABLE $name");
        return $response['data'];
    }
}
