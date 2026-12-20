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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class LegacyUrlTest extends FunctionalTestCase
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

    /**
     * @return array<string, array{string, string}>
     */
    public static function legacyUrlProvider(): array
    {
        $base = '/resources/documentation/english';

        return [
            'pipe separators (as stored by RealURL)' => ['/General%7CIntroduction%7CArchitecture.html', $base . '/General/Introduction/Architecture.html'],
            'literal pipe separators' => ['/General|Introduction|Architecture.html', $base . '/General/Introduction/Architecture.html'],
            'backslash separators' => ['/General%5CIntroduction%5CArchitecture.html', $base . '/General/Introduction/Architecture.html'],
            'explicit root document' => ['/index.html', $base . '.html'],
            'doubled .html' => ['/General/Introduction/Architecture.html.html', $base . '/General/Introduction/Architecture.html'],
            'duplicate slashes' => ['/General//Introduction/Architecture.html', $base . '/General/Introduction/Architecture.html'],
        ];
    }

    #[Test]
    #[DataProvider('legacyUrlProvider')]
    public function legacyUrlsAreRedirectedToTheCanonicalUrl(string $path, string $expected): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/resources/documentation/english' . $path),
            null,
            false
        );

        self::assertSame(301, $response->getStatusCode(), $path);
        self::assertSame($expected, $response->getHeaderLine('Location'));
    }

    #[Test]
    public function canonicalUrlsAreNotRedirected(): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/resources/documentation/english/General/Introduction/Architecture.html'),
            null,
            false
        );

        self::assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function legacyUrlsOfUnknownChaptersAreNotFound(): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/resources/documentation/english/Nope%7CMissing.html'),
            null,
            false
        );

        self::assertSame(404, $response->getStatusCode());
    }
}
