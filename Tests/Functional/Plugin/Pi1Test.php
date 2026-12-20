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

class Pi1Test extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['causal/restdoc'];

    protected array $pathsToProvideInTestInstance = [
        'typo3conf/ext/restdoc/Tests/Fixtures/lionsbase' => 'fileadmin/_rest/lionsbase',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/pages_and_content.csv');
        $siteWriter = GeneralUtility::makeInstance(SiteWriter::class);
        // Same routing as the production website: ".html" suffix and the chapter as dynamic (but static, i.e. without cHash) part of the URL
        $configuration = [
            'rootPageId' => 1,
            'base' => 'http://localhost/',
            'languages' => [
                ['languageId' => 0, 'title' => 'English', 'locale' => 'en_US.UTF-8', 'base' => '/', 'navigationTitle' => 'English', 'flag' => 'us'],
            ],
            'routeEnhancers' => [
                'PageTypeSuffix' => [
                    'type' => 'PageType',
                    'default' => '.html',
                    'index' => '',
                    'map' => ['.html' => 0],
                ],
                'Restdoc' => [
                    'type' => 'Plugin',
                    'namespace' => 'tx_restdoc_pi1',
                    'routePath' => '/{doc}',
                    'limitToPages' => [2],
                    'requirements' => ['doc' => '.+'],
                    'static' => ['doc' => true],
                ],
            ],
        ];
        $siteWriter->write('restdoc', $configuration);
        $this->setUpFrontendRootPage(1, [
            'constants' => ['EXT:restdoc/Configuration/TypoScript/constants.typoscript'],
            'setup' => [
                'EXT:restdoc/Configuration/TypoScript/setup.typoscript',
                'EXT:restdoc/Tests/Functional/Fixtures/Frontend.typoscript',
            ],
        ]);
    }

    #[Test]
    public function contentTypeIsRegistered(): void
    {
        $values = array_column($GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'], 'value');

        self::assertContains('restdoc_pi1', $values);
        self::assertStringContainsString('Pi1.xml', (string)$GLOBALS['TCA']['tt_content']['types']['restdoc_pi1']['columnsOverrides']['pi_flexform']['config']['ds']);
    }

    #[Test]
    public function rootDocumentIsRendered(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/resources/documentation/english.html'));

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('tx-restdoc-pi1', $body);
        self::assertStringContainsString('LionsBase Documentation', $body);
    }

    #[Test]
    public function chapterIsSelectedByTheDocumentArgument(): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/resources/documentation/english/General/Introduction/Architecture.html')
        );

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('Architecture of LionsBase', $body);
        // Links are rewritten to transparent URLs
        self::assertStringContainsString('href="/resources/documentation/english/General/Introduction/Architecture.html#img-architecture-overview"', $body);
        // ... including links to other manuals of the same tree
        self::assertStringContainsString('href="/resources/documentation/english/LionsBaseMobile/IOS/05-2-0.html#lionsbase-mobile-ios-520-exchange"', $body);
        // ... and images are served from the documentation itself
        self::assertStringContainsString('src="/fileadmin/_rest/lionsbase/en/_images/Exchange-Information.png"', $body);
        self::assertStringNotContainsString('cHash', $body);
        self::assertStringNotContainsString('tx_restdoc_pi1', $body);
    }

    #[Test]
    public function unknownChapterAnswersNotFound(): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/resources/documentation/english/Nope/Missing.html')
        );

        self::assertSame(404, $response->getStatusCode());
    }

    #[Test]
    public function pathTraversalAnswersNotFound(): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/?id=1&tx_restdoc_pi1[doc]=../../../typo3conf/LocalConfiguration')
        );

        self::assertSame(404, $response->getStatusCode());
    }
}
