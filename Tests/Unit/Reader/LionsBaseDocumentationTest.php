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

namespace Causal\Restdoc\Tests\Unit\Reader;

use Causal\Restdoc\Reader\SphinxJson;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Characterisation tests of the reader against (a subset of) the real production documentation.
 */
class LionsBaseDocumentationTest extends UnitTestCase
{
    private function reader(string $language, string $document): SphinxJson
    {
        $reader = (new SphinxJson())
            ->setPath(dirname(__DIR__, 2) . '/Fixtures/lionsbase/' . $language . '/')
            ->setDocument($document)
            ->setDefaultFile('index');
        self::assertTrue($reader->load());

        return $reader;
    }

    #[Test]
    public function rootDocumentIsLoadedFromLowercaseIndex(): void
    {
        $reader = $this->reader('en', 'index/');

        self::assertSame('LionsBase Documentation', $reader->getTitle());
        self::assertSame('index', $reader->getCurrentPageName());
        self::assertSame([], $reader->getParentDocuments());
        self::assertNull($reader->getPreviousDocument());
        self::assertSame('General/Index/', $reader->getNextDocument()['link']);
    }

    #[Test]
    public function nestedChapterExposesNavigation(): void
    {
        $reader = $this->reader('en', 'General/Introduction/Architecture/');

        self::assertSame('Architecture of LionsBase', $reader->getTitle());
        self::assertSame('General/Introduction/Architecture', $reader->getCurrentPageName());
        self::assertSame('../Overview/', $reader->getPreviousDocument()['link']);
        self::assertSame('../../GettingStarted/Index/', $reader->getNextDocument()['link']);
        self::assertSame(
            ['General', 'Introduction'],
            array_column($reader->getParentDocuments(), 'title')
        );
    }

    #[Test]
    public function directoryFallsBackToIndexChapter(): void
    {
        $reader = (new SphinxJson())
            ->setPath(dirname(__DIR__, 2) . '/Fixtures/lionsbase/en/')
            ->setDocument('General/Introduction/')
            ->setDefaultFile('Index');

        self::assertTrue($reader->load());
        self::assertSame('General/Introduction/Index.fjson', $reader->getJsonFilename());
    }

    #[Test]
    public function missingChapterThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->reader('en', 'Nope/Missing/');
    }

    #[Test]
    #[DataProvider('languages')]
    public function sameChapterExistsInEveryDocumentationLanguage(string $language): void
    {
        $reader = $this->reader($language, 'General/Introduction/Architecture/');

        self::assertSame('General/Introduction/Architecture.fjson', $reader->getJsonFilename());
        self::assertNotSame('', $reader->getTitle());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function languages(): array
    {
        return ['English' => ['en'], 'French' => ['fr']];
    }
}
