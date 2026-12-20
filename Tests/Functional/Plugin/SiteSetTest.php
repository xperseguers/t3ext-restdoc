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
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class SiteSetTest extends FunctionalTestCase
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
            'dependencies' => ['causal/restdoc', 'causal/restdoc-bootstrap5'],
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
        // Nothing but the site sets: no static template
        $this->setUpFrontendRootPage(1, [
            'setup' => [
                'EXT:restdoc/Tests/Functional/Fixtures/Frontend.typoscript',
                'EXT:restdoc/Tests/Functional/Fixtures/Menus.typoscript',
            ],
        ]);
        // The root template must not clear the TypoScript provided by the site sets
        $this->get(ConnectionPool::class)->getConnectionForTable('sys_template')->update('sys_template', ['clear' => 0], ['pid' => 1]);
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
    public function siteSetsProvideTheConfiguration(): void
    {
        $body = $this->fetch('/General/Introduction/Architecture.html');

        $toc = $this->section($body, 'toc');
        self::assertStringContainsString('<a class="nav-link px-0 active fw-bold" aria-current="page"', $toc);
        self::assertStringContainsString('class="pagination flex-wrap"', $this->section($body, 'quick'));
        self::assertStringContainsString('Css/bootstrap5.css', $body);
    }
}
