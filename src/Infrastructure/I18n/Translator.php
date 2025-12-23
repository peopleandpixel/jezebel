<?php

namespace Jezebel\Infrastructure\I18n;

use Nette\Localization\Translator as NetteTranslator;

class Translator implements NetteTranslator
{
    private array $translations = [];
    private string $locale = 'en';

    public function __construct(string $langDir, string $locale = 'en')
    {
        $this->locale = $locale;
        $file = $langDir . '/' . $locale . '.php';
        if (file_exists($file)) {
            $this->translations = require $file;
        }
    }

    public function translate(mixed $message, ...$parameters): string
    {
        $key = (string)$message;
        $translation = $this->translations[$key] ?? $key;

        if (!empty($parameters)) {
            return vsprintf($translation, $parameters);
        }

        return $translation;
    }

    public function __invoke(mixed $message, ...$parameters): string
    {
        return $this->translate($message, ...$parameters);
    }

    public function getLocale(): string
    {
        return $this->locale;
    }
}
