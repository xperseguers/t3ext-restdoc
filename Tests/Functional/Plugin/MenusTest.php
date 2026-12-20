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

namespace Causal\Restdoc\Tests\Functional\Plugin;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class MenusTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['install'];

    protected array $testExtensionsToLoad = ['causal/restdoc'];

    protected array $pathsToProvideInTestInstance = [
        'typo3conf/ext/restdoc/Tests/Fixtures/lionsbase' => 'fileadmin/_rest/lionsbase',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/pages_and_content.csv');
        GeneralUtility::makeInstance(SiteWriter::class)->write('restdoc', [
            'rootPageId' => 1,
            'base' => 'http://localhost/',
            'languages' => [
                ['languageId' => 0, 'title' => 'English', 'locale' => 'en_US.UTF-8', 'base' => '/', 'navigationTitle' => 'English', 'flag' => 'us'],
            ],
            'routeEnhancers' => [
                'PageTypeSuffix' => ['type' => 'PageType', 'default' => '.html', 'index' => '', 'map' => ['.html' => 0]],
                'Restdoc' => [
                    'type' => 'Plugin',
                    'namespace' => 'tx_restdoc_pi1',
                    'routePath' => '/{doc}',
                    'limitToPages' => [2],
                    'requirements' => ['doc' => '.+'],
                    'static' => ['doc' => true],
                ],
            ],
        ]);
        $this->setUpFrontendRootPage(1, [
            'constants' => ['EXT:restdoc/Configuration/TypoScript/constants.typoscript'],
            'setup' => [
                'EXT:restdoc/Configuration/TypoScript/setup.typoscript',
                'EXT:restdoc/Tests/Functional/Fixtures/Frontend.typoscript',
                'EXT:restdoc/Tests/Functional/Fixtures/Menus.typoscript',
            ],
        ]);
    }

    private function fetch(string $path): string
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/resources/documentation/english' . $path));
        self::assertSame(200, $response->getStatusCode());

        return (string)$response->getBody();
    }

    private function section(string $body, string $id): string
    {
        self::assertSame(1, preg_match('#<div id="' . $id . '">(.*?)</div>(?=<div id=|\s)#s', $body, $m), 'Missing section ' . $id);

        return $m[1];
    }

    #[Test]
    public function tableOfContentsLinksToSections(): void
    {
        $toc = $this->section($this->fetch('/General/Introduction/Architecture.html'), 'toc');

        self::assertStringContainsString('<li class="current">', $toc);
        self::assertStringContainsString('Architecture of LionsBase', $toc);
        self::assertStringContainsString('href="/resources/documentation/english/General/Introduction/Architecture.html#overview"', $toc);
        // Previous and next topics
        self::assertStringContainsString('href="/resources/documentation/english/General/Introduction/Overview.html"', $toc);
        self::assertStringContainsString('Getting started', $toc);
        self::assertStringContainsString('href="/resources/documentation/english/General/GettingStarted/Index.html"', $toc);
    }

    #[Test]
    public function masterTableOfContentsLinksToTheWholeDocumentation(): void
    {
        $master = $this->section($this->fetch('/General/Introduction/Architecture.html'), 'master');

        self::assertStringContainsString('href="/resources/documentation/english.html"', $master);
        self::assertMatchesRegularExpression('#href="/resources/documentation/english/General/Index.html"#', $master);
    }

    #[Test]
    public function breadcrumbContainsParentsWithRootAndCurrentChapter(): void
    {
        $crumb = $this->section($this->fetch('/General/Introduction/Architecture.html'), 'breadcrumb');

        self::assertStringContainsString('href="/resources/documentation/english.html"', $crumb);
        self::assertStringContainsString('href="/resources/documentation/english/General/Index.html"', $crumb);
        self::assertStringContainsString('href="/resources/documentation/english/General/Introduction/Index.html"', $crumb);
        self::assertStringContainsString('Architecture of LionsBase', $crumb);
        // Current chapter is not linked
        self::assertStringNotContainsString('href="/resources/documentation/english/General/Introduction/Architecture.html"', $crumb);
    }

    #[Test]
    public function quickNavigationLinksAndHeadPagination(): void
    {
        $body = $this->fetch('/General/Introduction/Architecture.html');
        $quick = $this->section($body, 'quick');

        self::assertStringContainsString('http://localhost/resources/documentation/english/General/Introduction/Overview.html', $quick);
        self::assertStringContainsString('http://localhost/resources/documentation/english/General/GettingStarted/Index.html', $quick);
        self::assertStringContainsString('/resources/documentation/english/_sources/General/Introduction/Architecture.rst.txt.html', $quick);
        self::assertStringContainsString('<link rel="prev"', $body);
        self::assertStringContainsString('<link rel="next"', $body);
        self::assertStringContainsString('<link rel="top"', $body);
    }

    #[Test]
    public function recentListsChaptersByModificationTime(): void
    {
        $recent = $this->section($this->fetch('.html'), 'recent');

        self::assertStringContainsString('<li>', $recent);
        self::assertStringContainsString('tx-restdoc-date', $recent);
        self::assertStringNotContainsString('genindex', $recent);
    }
}
