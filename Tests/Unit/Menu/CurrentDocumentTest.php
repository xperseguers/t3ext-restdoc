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

namespace Causal\Restdoc\Tests\Unit\Menu;

use Causal\Restdoc\Menu\CurrentDocument;
use Causal\Restdoc\Reader\SphinxJson;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class CurrentDocumentTest extends UnitTestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function linksProvider(): array
    {
        return [
            'sibling' => ['General/Introduction/Architecture/', '../Overview/', 'General/Introduction/Overview/'],
            'other branch' => ['General/Introduction/Architecture/', '../../GettingStarted/Index/', 'General/GettingStarted/Index/'],
            'parent' => ['General/Introduction/Architecture/', '../Index/', 'General/Introduction/Index/'],
            'from root document' => ['index/', 'General/Index/', 'General/Index/'],
            'root document as parent' => ['General/Index/', '../../index/', 'index/'],
        ];
    }

    #[Test]
    #[DataProvider('linksProvider')]
    public function relativeLinksAreResolvedAgainstTheCurrentDocument(string $document, string $link, string $expected): void
    {
        $reader = (new SphinxJson())->setDefaultFile('index')->setDocument($document);
        $current = new CurrentDocument();
        $current->reader = $reader;

        self::assertSame($expected, $current->resolve($link));
    }
}
