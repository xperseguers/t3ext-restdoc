<?php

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
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Testcase for class \Causal\Restdoc\Reader\SphinxJson.
 */
class SphinxJsonTest extends UnitTestCase
{
    /** @var string */
    protected $fixturePath;

    /** @var SphinxJson */
    protected $sphinxReader;

    /** @var mixed */
    protected $buffer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixturePath = dirname(__DIR__, 2) . '/Fixtures/_build/json/';
        $this->sphinxReader = new SphinxJson();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        unset($this->fixturePath, $this->sphinxReader, $this->buffer);
    }

    #[Test]
    public function pathIsMandatory(): void
    {
        $this->expectException(\RuntimeException::class);
        // No path specified
        $this->sphinxReader->load();
    }

    #[Test]
    public function documentIsMandatory(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->sphinxReader->setPath($this->fixturePath);
        $this->sphinxReader->load();
    }

    #[Test]
    public function canLoadExistingDocument(): void
    {
        self::assertTrue($this->initializeReader('index/'));
    }

    #[Test]
    public function canExtractTitle(): void
    {
        $this->initializeReader('intro/');
        $value = $this->sphinxReader->getTitle();
        $expected = 'Introduction';
        self::assertEquals($expected, $value);
    }

    #[Test]
    public function canExtractSourceName(): void
    {
        $this->initializeReader('intro/');
        $value = $this->sphinxReader->getSourceName();
        $expected = 'intro.txt';
        self::assertEquals($expected, $value);
    }

    #[Test]
    public function canExtractCurrentPageName(): void
    {
        $this->initializeReader('intro/');
        $value = $this->sphinxReader->getCurrentPageName();
        $expected = 'intro';
        self::assertEquals($expected, $value);
    }

    #[Test]
    public function canRetrieveListOfLabels(): void
    {
        $this->initializeReader('index/');
        $references = $this->sphinxReader->getReferences();

        self::assertEquals('Welcome to Test Project\'s documentation!', $references['']['start']['title']);
        self::assertEquals('Introduction', $references['intro']['introduction']['title']);
        self::assertEquals('Some Other Chapter', $references['subdirectory']['some_other_chapter']['title']);
        self::assertSame('subdirectory/#some-other-chapter', $references['subdirectory']['some_other_chapter']['link']);
        self::assertSame('#start', $references['']['start']['link']);
    }

    #[Test]
    public function canExtractTableOfContentsForIndex(): void
    {
        $this->initializeReader('index/');
        $this->buffer = [];

        $toc = $this->sphinxReader->getTableOfContents([$this, 'getLink']);
        self::assertNotSame($toc, '');

        $expectedLinks = [
            'index/#',
            'index/#indices-and-tables',
        ];
        self::assertEquals($expectedLinks, $this->buffer);
    }

    #[Test]
    public function canExtractTableOfContentsForChapterIntroduction(): void
    {
        $this->initializeReader('intro/');
        $this->buffer = [];

        $toc = $this->sphinxReader->getTableOfContents([$this, 'getLink']);
        self::assertNotSame($toc, '');

        $expectedLinks = [
            'intro/#',
        ];
        self::assertEquals($expectedLinks, $this->buffer);
    }

    #[Test]
    public function canExtractPreviousDocumentInSameDirectory(): void
    {
        $this->initializeReader('intro/');
        $value = $this->sphinxReader->getPreviousDocument();
        $expected = [
            'link' => '../',
            'title' => 'Welcome to Test Project&#8217;s documentation!',
        ];
        self::assertEquals($expected, $value);
    }

    #[Test]
    public function canExtractPreviousDocumentInOtherDirectory(): void
    {
        $this->initializeReader('subdirectory/index/');
        $value = $this->sphinxReader->getPreviousDocument();
        $expected = [
            'link' => '../intro/',
            'title' => 'Introduction',
        ];
        self::assertEquals($expected, $value);
    }

    #[Test]
    public function canExtractNextDocumentInSameDirectory(): void
    {
        $this->initializeReader('index/');
        $value = $this->sphinxReader->getNextDocument();
        $expected = [
            'link' => 'intro/',
            'title' => 'Introduction',
        ];
        self::assertEquals($expected, $value);
    }

    #[Test]
    public function canExtractNextDocumentInOtherDirectory(): void
    {
        $this->initializeReader('intro/');
        $value = $this->sphinxReader->getNextDocument();
        $expected = [
            'link' => '../subdirectory/',
            'title' => 'Some other chapter',
        ];
        self::assertEquals($expected, $value);
    }

    #[Test]
    public function canExtractIndexEntries(): void
    {
        $this->initializeReader('genindex/');
        $value = $this->sphinxReader->getIndexEntries();
        self::assertIsArray($value, 'null instead of array');
        self::assertTrue(count($value) > 0, 'Expected at least 1 index entry');
    }

    /**
     * Generates a link to navigate within a reST documentation project.
     *
     * @param string $document Target document
     * @param bool $absolute Whether absolute URI should be generated
     * @param int $rootPage UID of the page showing the documentation
     * @return string
     */
    public function getLink(string $document, bool $absolute = false, int $rootPage = 0): string
    {
        $this->buffer[] = $document;
        return $document;
    }

    /**
     * Initializes the reader.
     *
     * @param string $document
     * @return bool
     */
    protected function initializeReader(string $document): bool
    {
        $this->sphinxReader->setPath($this->fixturePath);
        $this->sphinxReader->setDocument($document);
        return $this->sphinxReader->load();
    }
}
