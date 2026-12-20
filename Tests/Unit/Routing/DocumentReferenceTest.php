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

use Causal\Restdoc\Routing\DocumentReference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class DocumentReferenceTest extends UnitTestCase
{
    /**
     * @return array<string, array{string, string, string, array<string, mixed>, string}>
     */
    public static function references(): array
    {
        return [
            'chapter' => ['General/Introduction/Architecture/', 'chapter', 'General/Introduction/Architecture', [], ''],
            'chapter with anchor' => ['General/Introduction/Architecture/#security', 'chapter', 'General/Introduction/Architecture', [], 'security'],
            'current chapter anchor' => ['General/Index/#', 'chapter', 'General/Index', [], ''],
            'html suffix' => ['General/Index.html', 'chapter', 'General/Index', [], ''],
            'query' => ['search/?q=foo&amp;area=default', 'chapter', 'search', ['q' => 'foo', 'area' => 'default'], ''],
            'query and anchor' => ['genindex/?highlight=a%20b#A', 'chapter', 'genindex', ['highlight' => 'a b'], 'A'],
            'root' => ['', 'chapter', '', [], ''],
            'image' => ['_images/overview.png', 'asset', '_images/overview.png', [], ''],
            'download' => ['_downloads/LionsBase-en.pdf', 'asset', '_downloads/LionsBase-en.pdf', [], ''],
            'email' => ['mailto:john@example.com', 'mail', 'mailto:john@example.com', [], ''],
        ];
    }

    /**
     * @param array<string, mixed> $query
     */
    #[Test]
    #[DataProvider('references')]
    public function documentIsParsed(string $document, string $type, string $path, array $query, string $fragment): void
    {
        $reference = DocumentReference::parse($document);

        self::assertSame($type, $reference->type);
        self::assertSame($path, $reference->path);
        self::assertSame($query, $reference->query);
        self::assertSame($fragment, $reference->fragment);
    }
}
