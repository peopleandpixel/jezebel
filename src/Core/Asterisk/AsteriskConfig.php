<?php

namespace Jezebel\Core\Asterisk;

use RuntimeException;

class AsteriskConfig
{
    private array $sections = [];

    public function load(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new RuntimeException("Config file not found: $filePath");
        }

        $content = file_get_contents($filePath);
        $this->parse($content);
    }

    public function parse(string $content): void
    {
        $lines = explode("\n", $content);
        $currentSection = null;
        $currentSectionKey = null;
        $this->sections = [];
        $sectionCounters = [];

        foreach ($lines as $line) {
            $fullLine = trim($line);
            
            // Skip empty lines and full-line comments
            if ($fullLine === '' || str_starts_with($fullLine, ';') || str_starts_with($fullLine, '#')) {
                continue;
            }

            // Remove inline comments
            $line = preg_replace('/;.*$/', '', $fullLine);
            $line = trim($line);
            
            if ($line === '') {
                continue;
            }

            // Section header [section](templates) or [section](!)
            if (preg_match('/^\[(.*)\](?:\((.*)\))?$/', $line, $matches)) {
                $sectionName = $matches[1];
                $templates = $matches[2] ?? null;
                
                $currentSection = $sectionName;
                $sectionCounters[$sectionName] = ($sectionCounters[$sectionName] ?? 0) + 1;
                $currentSectionKey = $sectionName . '#' . $sectionCounters[$sectionName];

                $this->sections[$currentSectionKey] = [
                    '_name' => $sectionName,
                    '_templates' => $templates,
                    '_data' => []
                ];
                continue;
            }

            if ($currentSectionKey === null) {
                continue;
            }

            // Key = Value or Key => Value
            if (preg_match('/^(.*?)\s*(=>|=)\s*(.*)$/', $line, $matches)) {
                $key = trim($matches[1]);
                $operator = $matches[2];
                $value = trim($matches[3]);
                $this->addValue($currentSectionKey, $key, $value, $operator);
            } else {
                // Key without value (e.g. some flags or options)
                $this->addValue($currentSectionKey, $line, true);
            }
        }
    }

    private function addValue(string $sectionKey, string $key, mixed $value, string $operator = '='): void
    {
        if (isset($this->sections[$sectionKey]['_data'][$key])) {
            if (!is_array($this->sections[$sectionKey]['_data'][$key]) || isset($this->sections[$sectionKey]['_data'][$key]['value'])) {
                $this->sections[$sectionKey]['_data'][$key] = [
                    $this->sections[$sectionKey]['_data'][$key]
                ];
            }
            $this->sections[$sectionKey]['_data'][$key][] = ['value' => $value, 'operator' => $operator];
        } else {
            $this->sections[$sectionKey]['_data'][$key] = ['value' => $value, 'operator' => $operator];
        }
    }

    public function getSections(): array
    {
        $result = [];
        foreach ($this->sections as $key => $section) {
            $data = [];
            foreach ($section['_data'] as $k => $v) {
                if (isset($v['value'])) {
                    $data[$k] = $v['value'];
                } else {
                    $data[$k] = array_map(fn($item) => $item['value'], $v);
                }
            }
            $result[$key] = $data;
        }
        return $result;
    }

    public function getFullSections(): array
    {
        return $this->sections;
    }

    public function getSection(string $name): ?array
    {
        // Search for the first section matching the name (legacy support)
        foreach ($this->sections as $key => $section) {
            if ($section['_name'] === $name) {
                $data = [];
                foreach ($section['_data'] as $k => $v) {
                    if (isset($v['value'])) {
                        $data[$k] = $v['value'];
                    } else {
                        $data[$k] = array_map(fn($item) => $item['value'], $v);
                    }
                }
                return $data;
            }
        }
        return null;
    }

    public function getSectionByKey(string $key): ?array
    {
        $section = $this->sections[$key] ?? null;
        if (!$section) return null;

        $data = [];
        foreach ($section['_data'] as $k => $v) {
            if (isset($v['value'])) {
                $data[$k] = $v['value'];
            } else {
                $data[$k] = array_map(fn($item) => $item['value'], $v);
            }
        }
        return $data;
    }

    public function setSection(string $key, array $values, ?string $templates = null): void
    {
        $name = explode('#', $key)[0];
        $data = [];
        foreach ($values as $k => $v) {
            if (is_array($v)) {
                $data[$k] = array_map(fn($val) => ['value' => $val, 'operator' => $k === 'exten' ? '=>' : '='], $v);
            } else {
                $data[$k] = ['value' => $v, 'operator' => $k === 'exten' ? '=>' : '='];
            }
        }

        $this->sections[$key] = [
            '_name' => $name,
            '_templates' => $templates,
            '_data' => $data
        ];
    }

    public function generate(): string
    {
        $output = "";
        foreach ($this->sections as $section) {
            $sectionName = $section['_name'];
            $templates = $section['_templates'];
            $header = "[$sectionName]";
            if ($templates !== null) {
                $header .= "($templates)";
            }
            $output .= "$header\n";
            foreach ($section['_data'] as $key => $value) {
                if (isset($value['value'])) {
                    $this->appendLine($output, $key, $value['value'], $value['operator']);
                } else {
                    foreach ($value as $v) {
                        $this->appendLine($output, $key, $v['value'], $v['operator']);
                    }
                }
            }
            $output .= "\n";
        }
        return $output;
    }

    private function appendLine(string &$output, string $key, mixed $value, string $operator): void
    {
        if ($value === true) {
            $output .= "$key\n";
        } else {
            $output .= "$key $operator $value\n";
        }
    }

    public function save(string $filePath): void
    {
        if (file_put_contents($filePath, $this->generate()) === false) {
            throw new RuntimeException("Could not save config file: $filePath");
        }
    }
}
