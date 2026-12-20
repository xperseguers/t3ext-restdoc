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

namespace Causal\Restdoc\Resource;

/**
 * Root directory of a Sphinx JSON build, guaranteed to exist inside the public path.
 */
final class DocumentRoot
{
    /**
     * @param string $absolutePath Absolute path, with trailing slash
     * @param string $relativePath Path relative to the public path, with trailing slash
     * @param string $publicPath Absolute public path, with trailing slash
     */
    public function __construct(
        public readonly string $absolutePath,
        public readonly string $relativePath,
        public readonly string $publicPath,
    ) {}
}
