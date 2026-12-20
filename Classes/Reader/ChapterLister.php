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

namespace Causal\Restdoc\Reader;

use Causal\Restdoc\Resource\DocumentRoot;

/**
 * Lists the chapters of a documentation, with their modification time (the one of their JSON file).
 */
class ChapterLister
{
    /**
     * @param list<string> $exclude Chapters to exclude (technical pages are always excluded)
     * @param int $newerThan Only chapters modified after this timestamp
     * @return array<string, int> Modification time, indexed by chapter (e.g. "General/Index"), most recent first
     */
    public function list(DocumentRoot $documentRoot, array $exclude = [], int $newerThan = 0): array
    {
        $root = $documentRoot->absolutePath;
        $exclude = array_merge(
            array_map(static fn(string $c): string => trim($c, '/'), $exclude),
            ['genindex', 'search', 'searchindex', 'globalcontext']
        );

        $chapters = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'fjson') {
                continue;
            }
            $chapter = substr($file->getPathname(), strlen($root), -strlen('.fjson'));
            if (in_array($chapter, $exclude, true) || str_starts_with($chapter, '_')) {
                continue;
            }
            $modified = (int)$file->getMTime();
            if ($modified > $newerThan) {
                $chapters[$chapter] = $modified;
            }
        }
        arsort($chapters);

        return $chapters;
    }
}
