<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with TYPO3 source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace Causal\Restdoc\Tests\Unit\Configuration;

use Causal\Restdoc\Configuration\PluginSettings;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class PluginSettingsTest extends UnitTestCase
{
    #[Test]
    public function defaultsAreApplied(): void
    {
        $settings = PluginSettings::fromArray([]);

        self::assertSame('', $settings->path);
        self::assertSame('Index', $settings->defaultFile);
        self::assertSame('', $settings->mode);
        self::assertTrue($settings->advertiseSphinx);
        self::assertTrue($settings->addHeadPagination);
        self::assertTrue($settings->publishSources);
        self::assertFalse($settings->showPermanentLink);
        self::assertSame(50, $settings->documentStructureMaxDocuments);
    }

    #[Test]
    public function nonEmptyFlexFormValuesOverrideTypoScript(): void
    {
        $settings = PluginSettings::fromArray(
            ['path' => 'fileadmin/ts/', 'mode' => 'TOC'],
            ['path' => 'fileadmin/_rest/lionsbase/en/', 'mode' => 'BODY']
        );

        self::assertSame('fileadmin/_rest/lionsbase/en/', $settings->path);
        self::assertSame('BODY', $settings->mode);
    }

    #[Test]
    public function emptyFlexFormValuesKeepTypoScript(): void
    {
        $settings = PluginSettings::fromArray(
            ['path' => 'fileadmin/ts/', 'mode' => 'TOC'],
            ['path' => '', 'mode' => '  ']
        );

        self::assertSame('fileadmin/ts/', $settings->path);
        self::assertSame('TOC', $settings->mode);
    }

    #[Test]
    public function unknownModeIsDiscarded(): void
    {
        self::assertSame('', PluginSettings::fromArray(['mode' => 'FOO'])->mode);
        self::assertSame('SEARCH', PluginSettings::fromArray(['mode' => 'search'])->mode);
    }

    #[Test]
    public function rootPageIsOnlyKeptForModesNeedingIt(): void
    {
        self::assertSame(906, PluginSettings::fromArray(['mode' => 'SEARCH', 'rootPage' => '906'])->rootPage);
        self::assertSame(0, PluginSettings::fromArray(['mode' => 'BODY', 'rootPage' => '906'])->rootPage);
    }

    #[Test]
    public function booleanSettingsAreCast(): void
    {
        $settings = PluginSettings::fromArray(['publishSources' => '0', 'showPermanentLink' => '1', 'advertiseSphinx' => '0']);

        self::assertFalse($settings->publishSources);
        self::assertTrue($settings->showPermanentLink);
        self::assertFalse($settings->advertiseSphinx);
    }
}
