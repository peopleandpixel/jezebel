<?php

namespace Jezebel\Core\IVR;

class IVRCompiler
{
    public function compile(array $builderData, string $ivrName): array
    {
        $nodes = $builderData['drawflow']['Home']['data'] ?? [];
        if (empty($nodes)) {
            return [];
        }

        // Find start node
        $startNode = null;
        foreach ($nodes as $node) {
            if ($node['name'] === 'start') {
                $startNode = $node;
                break;
            }
        }

        $contextExtensions = [];
        if ($startNode) {
            $sLogic = "Answer()\n";
            $sLogic .= $this->compileNode($startNode, $nodes, $contextExtensions);
            $contextExtensions['s'] = explode("\n", trim($sLogic));
        }

        return $contextExtensions;
    }

    private function compileNode(array $node, array $nodes, array &$contextExtensions, int $depth = 0): string
    {
        if ($depth > 50) {
            return "Hangup()\n"; // Prevent infinite loops
        }
        $output = "";
        
        switch ($node['name']) {
            case 'start':
                $nextNode = $this->getNextNode($node, $nodes);
                if ($nextNode) {
                    $output .= $this->compileNode($nextNode, $nodes, $contextExtensions, $depth + 1);
                } else {
                    $output .= "Hangup()\n";
                }
                break;

            case 'playback':
                $file = $node['data']['file'] ?? 'silence/1';
                $output .= "Playback($file)\n";
                $nextNode = $this->getNextNode($node, $nodes);
                if ($nextNode) {
                    $output .= $this->compileNode($nextNode, $nodes, $contextExtensions, $depth + 1);
                } else {
                    $output .= "Hangup()\n";
                }
                break;

            case 'say':
                $text = $node['data']['text'] ?? '';
                if ($text) {
                    $output .= "Festival($text)\n";
                }
                $nextNode = $this->getNextNode($node, $nodes);
                if ($nextNode) {
                    $output .= $this->compileNode($nextNode, $nodes, $contextExtensions, $depth + 1);
                } else {
                    $output .= "Hangup()\n";
                }
                break;

            case 'record':
                $filename = $node['data']['filename'] ?? 'record-${UNIQUEID}';
                $output .= "Record($filename.wav,5,30)\n";
                $nextNode = $this->getNextNode($node, $nodes);
                if ($nextNode) {
                    $output .= $this->compileNode($nextNode, $nodes, $contextExtensions, $depth + 1);
                } else {
                    $output .= "Hangup()\n";
                }
                break;

            case 'wait':
                $seconds = $node['data']['seconds'] ?? 1;
                $output .= "Wait($seconds)\n";
                $nextNode = $this->getNextNode($node, $nodes);
                if ($nextNode) {
                    $output .= $this->compileNode($nextNode, $nodes, $contextExtensions, $depth + 1);
                } else {
                    $output .= "Hangup()\n";
                }
                break;

            case 'logic':
                $condition = $node['data']['condition'] ?? '';
                if ($condition) {
                    $trueNode = $this->getNextNodeForOutput($node, 'output_1', $nodes);
                    $falseNode = $this->getNextNodeForOutput($node, 'output_2', $nodes);
                    
                    if ($trueNode && $falseNode) {
                        $trueLabel = "true_" . $node['id'];
                        $falseLabel = "false_" . $node['id'];
                        $endLabel = "end_" . $node['id'];
                        $output .= "GotoIf($condition?$trueLabel:$falseLabel)\n";
                        
                        $output .= "same => n($trueLabel)," . trim($this->compileNode($trueNode, $nodes, $contextExtensions, $depth + 1)) . "\n";
                        $output .= "same => n,Goto($endLabel)\n";
                        
                        $output .= "same => n($falseLabel)," . trim($this->compileNode($falseNode, $nodes, $contextExtensions, $depth + 1)) . "\n";
                        $output .= "same => n($endLabel),NoOp(End of logic)\n";
                    } else if ($trueNode) {
                        $output .= "ExecIf($condition?NoOp(Condition True))\n";
                        $output .= $this->compileNode($trueNode, $nodes, $contextExtensions, $depth + 1);
                    } else if ($falseNode) {
                        $output .= "ExecIf(!$condition?NoOp(Condition False))\n";
                        $output .= $this->compileNode($falseNode, $nodes, $contextExtensions, $depth + 1);
                    } else {
                        $output .= "Hangup()\n";
                    }
                } else {
                    $output .= "Hangup()\n";
                }
                break;

            case 'transfer':
                $dest = $node['data']['destination'] ?? '';
                if ($dest) {
                    $output .= "Goto(dg,$dest,1)\n";
                } else {
                    $output .= "Hangup()\n";
                }
                break;

            case 'hangup':
                $output .= "Hangup()\n";
                break;

            case 'dial':
                $dest = $node['data']['destination'] ?? '';
                $timeout = $node['data']['timeout'] ?? 30;
                if ($dest) {
                    $output .= "Dial(PJSIP/$dest,$timeout)\n";
                }
                $nextNode = $this->getNextNode($node, $nodes);
                if ($nextNode) {
                    $output .= $this->compileNode($nextNode, $nodes, $contextExtensions, $depth + 1);
                } else {
                    $output .= "Hangup()\n";
                }
                break;

            case 'voicemail':
                $mailbox = $node['data']['mailbox'] ?? '';
                if ($mailbox) {
                    $output .= "Voicemail($mailbox,u)\n";
                }
                $output .= "Hangup()\n";
                break;

            case 'setvar':
                $name = $node['data']['name'] ?? '';
                $value = $node['data']['value'] ?? '';
                if ($name) {
                    $output .= "Set($name=$value)\n";
                }
                $nextNode = $this->getNextNode($node, $nodes);
                if ($nextNode) {
                    $output .= $this->compileNode($nextNode, $nodes, $contextExtensions, $depth + 1);
                } else {
                    $output .= "Hangup()\n";
                }
                break;

            case 'menu':
                $timeout = $node['data']['timeout'] ?? 5;
                $output .= "WaitExten($timeout)\n";
                
                // For Menu, we iterate over outputs
                foreach ($node['outputs'] as $key => $outputData) {
                    $match = preg_match('/output_(\d+)/', $key, $matches);
                    if (!$match) continue;
                    $outputIdx = (int)$matches[1];
                    
                    if ($outputIdx >= 1 && $outputIdx <= 10) {
                        $digit = $outputIdx - 1; // output_1 -> 0, output_2 -> 1, ...
                        $nextNode = $this->getNextNodeForOutput($node, $key, $nodes);
                        if ($nextNode) {
                            $logic = $this->compileNode($nextNode, $nodes, $contextExtensions, $depth + 1);
                            $contextExtensions[$digit] = explode("\n", trim($logic));
                        }
                    } elseif ($outputIdx == 11) {
                        // Timeout
                        $nextNode = $this->getNextNodeForOutput($node, $key, $nodes);
                        if ($nextNode) {
                            $logic = $this->compileNode($nextNode, $nodes, $contextExtensions, $depth + 1);
                            $contextExtensions['t'] = explode("\n", trim($logic));
                        }
                    }
                }
                break;
        }

        return $output;
    }

    private function getNextNode(array $node, array $nodes): ?array
    {
        $connections = $node['outputs']['output_1']['connections'] ?? [];
        if (empty($connections)) {
            return null;
        }
        $nextId = (string)$connections[0]['node'];
        return $nodes[$nextId] ?? null;
    }

    private function getNextNodeForOutput(array $node, string $outputKey, array $nodes): ?array
    {
        $connections = $node['outputs'][$outputKey]['connections'] ?? [];
        if (empty($connections)) {
            return null;
        }
        $nextId = (string)$connections[0]['node'];
        return $nodes[$nextId] ?? null;
    }
}
