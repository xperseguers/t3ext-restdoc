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
 * Allows to modify the search form (mode SEARCH) before it is rendered.
 * Replaces the hook "searchFormHook" of previous versions.
 */
final class ModifySearchFormEvent
{
    /**
     * @param list<string> $javaScriptFiles Files (EXT:...) loaded together with the form
     * @param array<string, string> $attributes data-* attributes of the container, used by the JavaScript
     */
    public function __construct(
        public readonly string $documentRoot,
        private array $javaScriptFiles,
        private array $attributes,
    ) {}

    /**
     * @return list<string>
     */
    public function getJavaScriptFiles(): array
    {
        return $this->javaScriptFiles;
    }

    /**
     * @param list<string> $javaScriptFiles
     */
    public function setJavaScriptFiles(array $javaScriptFiles): void
    {
        $this->javaScriptFiles = $javaScriptFiles;
    }

    /**
     * @return array<string, string>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * @param array<string, string> $attributes
     */
    public function setAttributes(array $attributes): void
    {
        $this->attributes = $attributes;
    }
}
