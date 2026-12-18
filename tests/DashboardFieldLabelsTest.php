<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Dashboard\Tests;

use Clesson\Silverstripe\Dashboard\Forms\DashboardField;
use DOMDocument;
use DOMElement;
use PHPUnit\Framework\Attributes\DataProvider;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\i18n\i18n;
use Symfony\Component\Yaml\Yaml;

/**
 * Ensures that all texts of the dashboard frontend are translated and reach the script.
 *
 * @package Clesson\Silverstripe\Dashboard
 * @subpackage Tests
 */
class DashboardFieldLabelsTest extends SapphireTest
{
    /** Translation key per data-label-* attribute. */
    private const LABELS = [
        'manage-panels' => 'MANAGE_PANELS',
        'no-panels' => 'NO_PANELS',
        'close' => 'CLOSE',
        'single' => 'WIDTH_SINGLE',
        'double' => 'WIDTH_DOUBLE',
        'loading' => 'LOADING',
        'load-error' => 'LOAD_ERROR',
        'panel-load-error' => 'PANEL_LOAD_ERROR',
        'settings' => 'SETTINGS',
        'save' => 'SAVE',
    ];

    /**
     * @return array<string, array{string}>
     */
    public static function provideLanguages(): array
    {
        return ['en' => ['en'], 'de' => ['de'], 'fr' => ['fr'], 'it' => ['it'], 'nl' => ['nl'], 'es' => ['es']];
    }

    /**
     * The rendered field contains every label in the current language.
     */
    #[DataProvider('provideLanguages')]
    public function testRendersTranslatedLabels(string $language): void
    {
        $expected = Yaml::parseFile(dirname(__DIR__) . "/lang/$language.yml")[$language][DashboardField::class];
        $element = i18n::with_locale($language, fn (): DOMElement => $this->renderField());

        foreach (self::LABELS as $attribute => $key) {
            $this->assertSame($expected[$key], $element->getAttribute('data-label-' . $attribute), $key);
        }
    }

    /**
     * The shipped script reads every label the template provides, and no others.
     */
    public function testShippedScriptReadsEveryLabel(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__) . '/client/admin/dist/bundle.js');
        preg_match_all("/_label\('([a-z-]+)'/", $script, $matches);

        $this->assertEqualsCanonicalizing(array_keys(self::LABELS), array_values(array_unique($matches[1])));
    }

    /**
     * Renders the field and returns its root element.
     */
    private function renderField(): DOMElement
    {
        $document = new DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">' . DashboardField::create('Test', 'test')->Field(), LIBXML_NOERROR);

        return $document->getElementsByTagName('div')->item(0);
    }
}
