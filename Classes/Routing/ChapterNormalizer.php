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

namespace Causal\Restdoc\Routing;

/**
 * Turns the dynamic part of an URL into a safe, canonical Sphinx chapter.
 */
class ChapterNormalizer
{
    /**
     * Separators used by former versions of the extension in place of the slash.
     */
    private const LEGACY_SEPARATORS = ['|', '\\'];

    /**
     * @return NormalizedChapter|null null if the value cannot be a chapter (path traversal, control characters, ...)
     */
    public function normalize(string $raw, string $defaultFile = 'index'): ?NormalizedChapter
    {
        if (preg_match('/[\x00-\x1f\x7f]/', $raw)) {
            return null;
        }

        $value = str_replace(self::LEGACY_SEPARATORS, '/', $raw);
        $canonical = $value === $raw;

        if (str_ends_with($value, '.html')) {
            $value = substr($value, 0, -5);
            $canonical = false;
        }

        $segments = [];
        foreach (explode('/', $value) as $segment) {
            if ($segment === '') {
                continue;
            }
            if ($segment === '.' || $segment === '..') {
                return null;
            }
            $segments[] = $segment;
        }
        $chapter = implode('/', $segments);
        if ($chapter !== trim($raw, '/') && $canonical) {
            // Duplicate slashes
            $canonical = false;
        }
        if (str_ends_with($raw, '/') && $raw !== '/') {
            $canonical = false;
        }

        if ($chapter !== '' && strcasecmp($chapter, $defaultFile) === 0) {
            // Explicit root document: the canonical URL is the one of the page itself
            return new NormalizedChapter('', false);
        }

        return new NormalizedChapter($chapter, $canonical);
    }
}
