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

namespace Causal\Restdoc\Tests\Functional\Sitemap;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class RestdocXmlSitemapDataProviderTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['causal/restdoc'];

    protected array $coreExtensionsToLoad = ['install', 'seo'];

    // The sitemap is requested with a plain query string (the XML sitemap routing of EXT:seo is not part of the test site)
    protected array $configurationToUseInTestInstance = [
        'FE' => ['cacheHash' => ['enforceValidation' => false]],
    ];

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
                'PageTypeSuffix' => ['type' => 'PageType', 'default' => '.html', 'index' => '', 'map' => ['.html' => 0, 'sitemap.xml' => 1533906435]],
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
            'constants' => ['EXT:seo/Configuration/TypoScript/XmlSitemap/constants.typoscript'],
            'setup' => [
                'EXT:seo/Configuration/TypoScript/XmlSitemap/setup.typoscript',
                'EXT:restdoc/Tests/Functional/Fixtures/Sitemap.typoscript',
            ],
        ]);
    }

    #[Test]
    public function chaptersAreListedWithTransparentUrls(): void
    {
        // The name of the parameter changed in TYPO3 v14
        $parameter = (new Typo3Version())->getMajorVersion() >= 14 ? 'tx_seo%5Bsitemap%5D' : 'sitemap';
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/sitemap.xml?' . $parameter . '=restdoc'));

        self::assertSame(200, $response->getStatusCode(), strip_tags((string)$response->getBody()));
        $body = (string)$response->getBody();
        self::assertStringContainsString('<loc>http://localhost/resources/documentation/english/General/Introduction/Architecture.html</loc>', $body);
        self::assertStringContainsString('<lastmod>', $body);
        // Root document is the page itself
        self::assertStringContainsString('<loc>http://localhost/resources/documentation/english.html</loc>', $body);
        // Excluded chapters and technical files are not listed
        self::assertStringNotContainsString('General/Index.html', $body);
        self::assertStringNotContainsString('genindex', $body);
    }
}
