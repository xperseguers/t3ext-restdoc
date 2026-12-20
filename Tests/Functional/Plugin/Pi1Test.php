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
                    'limitToPages' => [1],
                    'requirements' => ['doc' => '.+'],
                    'static' => ['doc' => true],
                ],
            ],
        ];
        $siteWriter->write('restdoc', $configuration);
        $this->setUpFrontendRootPage(1, [
            'EXT:restdoc/Configuration/TypoScript/setup.typoscript',
            'EXT:restdoc/Tests/Functional/Fixtures/Frontend.typoscript',
        ], [
            // The root document of a Sphinx build is "index"
            'constants' => 'plugin.tx_restdoc.defaultFile = index',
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
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/'));

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('tx-restdoc-pi1', $body);
        self::assertStringContainsString('LionsBase Documentation', $body);
    }

    #[Test]
    public function chapterIsSelectedByTheDocumentArgument(): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/General/Introduction/Architecture.html')
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Architecture of LionsBase', (string)$response->getBody());
    }

    #[Test]
    public function unknownChapterAnswersNotFound(): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/Nope/Missing.html')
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
