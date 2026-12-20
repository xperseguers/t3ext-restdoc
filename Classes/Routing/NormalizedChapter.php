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

final class NormalizedChapter
{
    /**
     * @param string $chapter Canonical chapter, e.g. "General/Introduction/Architecture", empty for the root document
     * @param bool $isCanonical False when the requested form differs from the canonical one (legacy separators, explicit root document, ...) and should be redirected
     */
    public function __construct(
        public readonly string $chapter,
        public readonly bool $isCanonical,
    ) {}
}
