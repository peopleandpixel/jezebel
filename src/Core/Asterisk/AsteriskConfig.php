<?php

namespace Jezebel\Core\Asterisk;

use Jezebel\Infrastructure\Cache\CacheInterface;
use RuntimeException;

class AsteriskConfig
{
    private array $sections = [];
    private array $index = [];
    private static array $cache = [];
    private static array $indexCache = [];
    private ?string $cacheDir;
    private ?CacheInterface $cacheService;

    public function __construct(?string $cacheDir = null, ?CacheInterface $cacheService = null)
    {
        $this->cacheDir = $cacheDir;
        $this->cacheService = $cacheService;
    }

    public function load(string $filePath): void
    {
        if (isset(self::$cache[$filePath])) {
            $this->sections = self::$cache[$filePath];
            $this->index = self::$indexCache[$filePath] ?? [];
            return;
        }

        if (!file_exists($filePath)) {
            $this->sections = [];
            $this->index = [];
            return;
        }

        $mtime = filemtime($filePath);

        if ($this->cacheService) {
            $cached = $this->cacheService->get('config:' . md5($filePath));
            if ($cached && isset($cached['mtime']) && $cached['mtime'] === $mtime) {
                $this->sections = $cached['data'];
                $this->index = $cached['index'] ?? [];
                self::$cache[$filePath] = $this->sections;
                self::$indexCache[$filePath] = $this->index;
                return;
            }
        }

        $cacheFile = $this->getCacheFilePath($filePath);

        if ($cacheFile && file_exists($cacheFile)) {
            $cached = include $cacheFile;
            if (isset($cached['mtime']) && $cached['mtime'] === $mtime) {
                $this->sections = $cached['data'];
                $this->index = $cached['index'] ?? [];
                self::$cache[$filePath] = $this->sections;
                self::$indexCache[$filePath] = $this->index;
                return;
            }
        }

        $content = file_get_contents($filePath);
        $this->parse($content);
        
        if ($this->cacheService) {
            $this->cacheService->set('config:' . md5($filePath), [
                'mtime' => $mtime,
                'data' => $this->sections,
                'index' => $this->index
            ]);
        }

        if ($cacheFile) {
            $this->writeToCache($cacheFile, $mtime);
        }

        self::$cache[$filePath] = $this->sections;
        self::$indexCache[$filePath] = $this->index;
    }

    private function getCacheFilePath(string $filePath): ?string
    {
        if (!$this->cacheDir) {
            return null;
        }

        if (!is_dir($this->cacheDir) && !mkdir($this->cacheDir, 0775, true) && !is_dir($this->cacheDir)) {
            return null;
        }

        return $this->cacheDir . '/' . md5($filePath) . '.php';
    }

    private function writeToCache(string $cacheFile, int $mtime): void
    {
        $data = [
            'mtime' => $mtime,
            'data' => $this->sections,
            'index' => $this->index
        ];

        $content = "<?php\nreturn " . var_export($data, true) . ";\n";
        file_put_contents($cacheFile, $content);
    }

    public function parse(string $content): void
    {
        $lines = explode("\n", $content);
        $currentSection = null;
        $currentSectionKey = null;
        $this->sections = [];
        $this->index = [];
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

                if (!isset($this->index[$sectionName])) {
                    $this->index[$sectionName] = $currentSectionKey;
                }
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
            $data['_name'] = $section['_name'];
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

    public function readConfig(string $filename): array
    {
        // This is a helper for legacy calls that expect an array of sections
        // We ignore $filename for now as it's usually already loaded or handled by the controller
        return $this->getSections();
    }

    public function getFullSections(): array
    {
        return $this->sections;
    }

    public function getSection(string $name): ?array
    {
        $key = $this->index[$name] ?? null;
        if ($key) {
            return $this->getSectionByKey($key);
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

        if (!isset($this->index[$name])) {
            $this->index[$name] = $key;
        }
    }

    public function removeSection(string $key): void
    {
        $name = $this->sections[$key]['_name'] ?? null;
        unset($this->sections[$key]);
        if ($name && ($this->index[$name] ?? null) === $key) {
            unset($this->index[$name]);
            // Re-index if there are other sections with same name
            foreach ($this->sections as $k => $section) {
                if ($section['_name'] === $name) {
                    $this->index[$name] = $k;
                    break;
                }
            }
        }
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
        $content = $this->generate();
        if (file_put_contents($filePath, $content) === false) {
            throw new RuntimeException("Could not save config file: $filePath");
        }
        
        $mtime = filemtime($filePath);

        if ($this->cacheService) {
            $this->cacheService->set('config:' . md5($filePath), [
                'mtime' => $mtime,
                'data' => $this->sections,
                'index' => $this->index
            ]);
        }

        $cacheFile = $this->getCacheFilePath($filePath);
        if ($cacheFile) {
            $this->writeToCache($cacheFile, $mtime);
        }

        self::$cache[$filePath] = $this->sections;
    }
    public static function clearStaticCache(): void
    {
        self::$cache = [];
    }
}
