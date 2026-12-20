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

namespace Causal\Restdoc\Tests\Functional\ContentObject;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Testcase for the REST_METADATA content object.
 */
class RestMetadataContentObjectTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['install'];

    protected array $testExtensionsToLoad = ['causal/restdoc'];

    protected array $pathsToProvideInTestInstance = [
        'typo3conf/ext/restdoc/Tests/Fixtures/lionsbase' => 'fileadmin/_rest/lionsbase',
    ];

    private string $body = '';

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
        ]);
        $this->setUpFrontendRootPage(1, [
            'setup' => [
                'EXT:restdoc/Tests/Functional/Fixtures/Frontend.typoscript',
                'EXT:restdoc/Tests/Functional/Fixtures/RestMetadata.typoscript',
            ],
        ]);
        $this->body = (string)$this->executeFrontendSubRequest(new InternalRequest('http://localhost/'))->getBody();
    }

    #[Test]
    public function canExtractProject(): void
    {
        self::assertStringContainsString('<p id="project">LionsBase</p>', $this->body);
    }

    #[Test]
    public function canProcessCopyrightWithDynamicPath(): void
    {
        self::assertStringContainsString('<p id="copyright">2015-2026, Causal Sàrl</p>', $this->body);
    }

    #[Test]
    public function missingOrUnsafeDocumentsGiveNothing(): void
    {
        self::assertStringNotContainsString('id="missing"', $this->body);
        self::assertStringNotContainsString('id="outside"', $this->body);
    }
}
