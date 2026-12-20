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

namespace Causal\Restdoc\Tests\Unit\Routing;

use Causal\Restdoc\Routing\ChapterNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class ChapterNormalizerTest extends UnitTestCase
{
    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function chapters(): array
    {
        return [
            'root' => ['', '', true],
            'simple chapter' => ['General/Introduction/Architecture', 'General/Introduction/Architecture', true],
            'trailing slash' => ['General/Introduction/', 'General/Introduction', false],
            'duplicate slashes' => ['General//Introduction', 'General/Introduction', false],
            'html suffix' => ['General/Index.html', 'General/Index', false],
            'legacy pipe separator' => ['CLBM|GettingStarted|UnderstandingRole', 'CLBM/GettingStarted/UnderstandingRole', false],
            'legacy backslash separator' => ['CLBM\\GettingStarted\\Index', 'CLBM/GettingStarted/Index', false],
            'explicit root document' => ['index', '', false],
            'explicit root document, other case' => ['Index', '', false],
            'sources' => ['_sources/General/Index.rst.txt', '_sources/General/Index.rst.txt', true],
        ];
    }

    #[Test]
    #[DataProvider('chapters')]
    public function chaptersAreNormalized(string $raw, string $expected, bool $isCanonical): void
    {
        $normalized = (new ChapterNormalizer())->normalize($raw, 'index');

        self::assertNotNull($normalized);
        self::assertSame($expected, $normalized->chapter);
        self::assertSame($isCanonical, $normalized->isCanonical);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeChapters(): array
    {
        return [
            'parent directory' => ['../secret'],
            'nested parent directory' => ['General/../../secret'],
            'legacy separator hiding parent' => ['General|..|..|secret'],
            'current directory' => ['General/./Index'],
            'null byte' => ["General/Index\0"],
            'control character' => ["General/\nIndex"],
        ];
    }

    #[Test]
    #[DataProvider('unsafeChapters')]
    public function unsafeChaptersAreRejected(string $raw): void
    {
        self::assertNull((new ChapterNormalizer())->normalize($raw));
    }
}
