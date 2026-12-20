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

class SearchAndSourcesTest extends FunctionalTestCase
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
            ],
        ]);
    }

    #[Test]
    public function searchFormPointsToTheSearchIndexAndTransparentUrls(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/resources/documentation/english/search.html'));

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('class="restdoc-search"', $body);
        self::assertStringContainsString('data-restdoc-index="/fileadmin/_rest/lionsbase/en/searchindex.json"', $body);
        // Links to chapters target the documentation page (rootPage), not the search page
        self::assertStringContainsString('data-restdoc-url="/resources/documentation/english/RESTDOCCHAPTER.html"', $body);
        self::assertStringContainsString('data-restdoc-url-root="/resources/documentation/english.html"', $body);
        self::assertMatchesRegularExpression('#<script[^>]+restdoc[^>]*\.js#', $body);
    }

    #[Test]
    public function chaptersLoadTheHighlightScript(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/resources/documentation/english/General/Introduction/Architecture.html'));

        self::assertMatchesRegularExpression('#<script[^>]+restdoc[^>]*\.js#', (string)$response->getBody());
    }

    #[Test]
    public function sourcesArePublishedAsPlainText(): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/resources/documentation/english/_sources/General/Introduction/Architecture.rst.txt.html')
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('text/plain', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('Architecture of LionsBase', (string)$response->getBody());
        self::assertNotSame('', $response->getHeaderLine('Last-Modified'));
    }

    #[Test]
    public function onlyExistingSourcesArePublished(): void
    {
        foreach (['_sources/Nope.rst.txt', '_sources/General/Introduction/Architecture.rst.txt.html/../../../searchindex.json', '_sources/../searchindex.json'] as $path) {
            $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/resources/documentation/english/' . $path));
            self::assertSame(404, $response->getStatusCode(), $path);
        }
    }
}
