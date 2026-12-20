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

class Bootstrap5Test extends FunctionalTestCase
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
                'EXT:restdoc/Configuration/TypoScript/Bootstrap5/setup.typoscript',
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
    public function tableOfContentsUsesNavComponent(): void
    {
        $toc = $this->section($this->fetch('/General/Introduction/Architecture.html'), 'toc');

        self::assertStringContainsString('<ul class="nav flex-column">', $toc);
        self::assertStringContainsString('<li class="nav-item"><a class="nav-link px-0 active fw-bold" aria-current="page" href="/resources/documentation/english/General/Introduction/Architecture.html">', $toc);
        self::assertStringContainsString('<a class="nav-link px-0" href="/resources/documentation/english/General/Introduction/Overview.html">', $toc);
    }

    #[Test]
    public function quickNavigationUsesPagination(): void
    {
        $quick = $this->section($this->fetch('/General/Introduction/Architecture.html'), 'quick');

        self::assertStringContainsString('<ul class="pagination flex-wrap">', $quick);
        self::assertStringContainsString('class="page-link"', $quick);
        self::assertStringContainsString('<li class="page-item">', $quick);
    }

    #[Test]
    public function breadcrumbUsesBootstrapClasses(): void
    {
        $breadcrumb = $this->section($this->fetch('/General/Introduction/Architecture.html'), 'breadcrumb');

        self::assertStringContainsString('breadcrumb-item', $breadcrumb);
    }

    #[Test]
    public function stylesheetIsIncluded(): void
    {
        self::assertStringContainsString('Css/bootstrap5.css', $this->fetch('/General/Introduction/Architecture.html'));
    }
}
