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

namespace Causal\Restdoc\Tests\Functional\Preview;

use Causal\Restdoc\Preview\PluginPreviewRenderer;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class PluginPreviewRendererTest extends FunctionalTestCase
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
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create('default');
    }

    private function render(string $path, string $mode, int $rootPage = 0): string
    {
        $flexForm = '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
            . '<field index="path"><value index="vDEF">' . $path . '</value></field>'
            . '<field index="mode"><value index="vDEF">' . $mode . '</value></field>'
            . '<field index="rootPage"><value index="vDEF">' . $rootPage . '</value></field>'
            . '</language></sheet></data></T3FlexForms>';
        $row = ['uid' => 1, 'pid' => 2, 'CType' => 'restdoc_pi1', 'pi_flexform' => $flexForm];

        $item = self::createStub(GridColumnItem::class);
        if (method_exists(GridColumnItem::class, 'getRow')) {
            // TYPO3 v14: the record is an object, the raw record is available with getRow()
            $item->method('getRow')->willReturn($row);
        } else {
            $item->method('getRecord')->willReturn($row);
        }

        return $this->get(PluginPreviewRenderer::class)->renderPageModulePreviewContent($item);
    }

    #[Test]
    public function showsModeAndDocumentation(): void
    {
        $preview = $this->render('fileadmin/_rest/lionsbase/en/', 'BODY');

        self::assertStringContainsString('fileadmin/_rest/lionsbase/en/', $preview);
        self::assertStringContainsString('Documentation</td>', $preview);
        self::assertStringNotContainsString('badge-danger', $preview);
        self::assertStringNotContainsString('Current page', $preview);
    }

    #[Test]
    public function warnsWhenTheDocumentationCannotBeFound(): void
    {
        self::assertStringContainsString('badge-danger', $this->render('fileadmin/_rest/nope/', 'BODY'));
        self::assertStringContainsString('badge-danger', $this->render('', 'BODY'));
    }

    #[Test]
    public function showsThePageOfTheDocumentationForSearch(): void
    {
        $preview = $this->render('fileadmin/_rest/lionsbase/en/', 'SEARCH', 2);

        self::assertStringContainsString('English [2]', $preview);
        self::assertStringContainsString('Current page', $this->render('fileadmin/_rest/lionsbase/en/', 'SEARCH'));
    }
}
