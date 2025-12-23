<?php

namespace Jezebel\Tests\Infrastructure\I18n;

use Jezebel\Infrastructure\I18n\Translator;
use PHPUnit\Framework\TestCase;

class TranslatorTest extends TestCase
{
    private string $langDir;

    protected function setUp(): void
    {
        $this->langDir = __DIR__ . '/../../../config/lang';
    }

    public function testTranslateEn(): void
    {
        $translator = new Translator($this->langDir, 'en');
        $this->assertEquals('Actions', $translator->translate('Actions'));
        $this->assertEquals('Welcome back, John!', $translator->translate('Welcome back, %s!', 'John'));
    }

    public function testTranslateDe(): void
    {
        $translator = new Translator($this->langDir, 'de');
        $this->assertEquals('Aktionen', $translator->translate('Actions'));
        $this->assertEquals('Willkommen zurück, John!', $translator->translate('Welcome back, %s!', 'John'));
    }

    public function testTranslateFr(): void
    {
        $translator = new Translator($this->langDir, 'fr');
        $this->assertEquals('Actions', $translator->translate('Actions'));
        $this->assertEquals('Bon retour, John !', $translator->translate('Welcome back, %s!', 'John'));
    }

    public function testTranslateEs(): void
    {
        $translator = new Translator($this->langDir, 'es');
        $this->assertEquals('Acciones', $translator->translate('Actions'));
        $this->assertEquals('¡Bienvenido de nuevo, John!', $translator->translate('Welcome back, %s!', 'John'));
    }

    public function testTranslatePt(): void
    {
        $translator = new Translator($this->langDir, 'pt');
        $this->assertEquals('Ações', $translator->translate('Actions'));
        $this->assertEquals('Bem-vindo de volta, John!', $translator->translate('Welcome back, %s!', 'John'));
    }

    public function testTranslatePl(): void
    {
        $translator = new Translator($this->langDir, 'pl');
        $this->assertEquals('Działania', $translator->translate('Actions'));
        $this->assertEquals('Witaj ponownie, John!', $translator->translate('Welcome back, %s!', 'John'));
    }

    public function testTranslateNl(): void
    {
        $translator = new Translator($this->langDir, 'nl');
        $this->assertEquals('Acties', $translator->translate('Actions'));
        $this->assertEquals('Welkom terug, John!', $translator->translate('Welcome back, %s!', 'John'));
    }

    public function testFallback(): void
    {
        $translator = new Translator($this->langDir, 'en');
        $this->assertEquals('Non-existent string', $translator->translate('Non-existent string'));
    }
}
