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

namespace Causal\Restdoc\Tests\Functional\Routing;

use Causal\Restdoc\Resource\DocumentRoot;
use Causal\Restdoc\Routing\DocumentUrlBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class DocumentUrlBuilderTest extends FunctionalTestCase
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

    private function createRequest(): ServerRequestInterface
    {
        $site = GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId(2);

        return (new ServerRequest('http://localhost/'))
            ->withAttribute('site', $site)
            ->withAttribute('language', $site->getDefaultLanguage())
            ->withAttribute('routing', new PageArguments(2, '0', []));
    }

    private function createDocumentRoot(): DocumentRoot
    {
        $publicPath = rtrim(Environment::getPublicPath(), '/') . '/';

        return new DocumentRoot($publicPath . 'fileadmin/_rest/lionsbase/en/', 'fileadmin/_rest/lionsbase/en/', $publicPath);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function documents(): array
    {
        return [
            'root' => ['', '/resources/documentation/english.html'],
            'explicit root' => ['index/', '/resources/documentation/english.html'],
            'chapter' => ['General/Introduction/Architecture/', '/resources/documentation/english/General/Introduction/Architecture.html'],
            'chapter with anchor' => ['General/Introduction/Architecture/#security', '/resources/documentation/english/General/Introduction/Architecture.html#security'],
            'directory index' => ['General/Index/', '/resources/documentation/english/General/Index.html'],
            'image' => ['_images/overview.png', '/fileadmin/_rest/lionsbase/en/_images/overview.png'],
            'download' => ['_downloads/LionsBase-en.pdf', '/fileadmin/_rest/lionsbase/en/_downloads/LionsBase-en.pdf'],
            'email' => ['mailto:john@example.com', 'mailto:john@example.com'],
        ];
    }

    #[Test]
    #[DataProvider('documents')]
    public function documentsAreMappedToTransparentUrls(string $document, string $expected): void
    {
        $url = (new DocumentUrlBuilder())->build($this->createRequest(), $this->createDocumentRoot(), $document);

        self::assertSame($expected, $url);
        self::assertStringNotContainsString('cHash', $url);
        self::assertStringNotContainsString('?id=', $url);
    }

    #[Test]
    public function absoluteUrlsAreSupported(): void
    {
        $url = (new DocumentUrlBuilder())->build($this->createRequest(), $this->createDocumentRoot(), 'General/Index/', 'index', true);

        self::assertSame('http://localhost/resources/documentation/english/General/Index.html', $url);
    }

    #[Test]
    public function absoluteUrlsToAssetsAreSupported(): void
    {
        $url = (new DocumentUrlBuilder())->build($this->createRequest(), $this->createDocumentRoot(), '_images/overview.png', 'index', true);

        self::assertSame('http://localhost/fileadmin/_rest/lionsbase/en/_images/overview.png', $url);
    }

    #[Test]
    #[DataProvider('chapters')]
    public function generatedUrlsResolveBackToTheSameChapter(string $chapter, string $expectedTitle): void
    {
        $request = $this->createRequest();
        $url = (new DocumentUrlBuilder())->buildForChapter($request->getAttribute('site'), $request->getAttribute('language'), 2, $chapter);

        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost' . $url));

        self::assertSame(200, $response->getStatusCode(), $url);
        self::assertStringContainsString($expectedTitle, (string)$response->getBody());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function chapters(): array
    {
        return [
            'root' => ['', 'LionsBase Documentation'],
            'chapter' => ['General/Introduction/Architecture', 'Architecture of LionsBase'],
            'directory index' => ['General/Index', 'General'],
        ];
    }
}
