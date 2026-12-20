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

class IndexAndReferencesTest extends FunctionalTestCase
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
    public function generalIndexListsEntriesWithTransparentUrls(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/resources/documentation/english/genindex.html'));

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('<h1>Index</h1>', $body);
        self::assertStringContainsString('<a href="#tx-restdoc-index-A">', $body);
        self::assertStringContainsString('href="/resources/documentation/english/General/Introduction/Architecture.html#architecture"><strong>Architecture</strong></a>, <a href="/resources/documentation/english/General/Introduction/Architecture.html#security">[1]</a>', $body);
        // Sub entries
        self::assertStringContainsString('<dd><dl>', $body);
        self::assertStringContainsString('>Network</a>', $body);
    }

    #[Test]
    public function referencesTargetTheDocumentationPage(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/resources/documentation/english/references.html'));

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('class="tx-restdoc-references"', $body);
        self::assertStringContainsString('href="/resources/documentation/english/General/Introduction/Architecture.html#architecture-overview">:ref:`architecture-overview`</a>', $body);
        self::assertStringContainsString('<dd>Architecture of LionsBase</dd>', $body);
        // Display name "-" stands for the name, and only labels are listed
        self::assertStringContainsString('<dd>img-exchange-information</dd>', $body);
        self::assertStringNotContainsString('std:doc', $body);
    }
}
