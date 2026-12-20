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

namespace Causal\Restdoc\Event;

/**
 * Allows to post-process the output of the plugin, whatever the mode.
 * Replaces the hook "renderHook" of previous versions.
 */
final class ModifyOutputEvent
{
    public function __construct(
        public readonly string $mode,
        public readonly string $documentRoot,
        public readonly string $document,
        private string $output,
    ) {}

    public function getOutput(): string
    {
        return $this->output;
    }

    public function setOutput(string $output): void
    {
        $this->output = $output;
    }
}
