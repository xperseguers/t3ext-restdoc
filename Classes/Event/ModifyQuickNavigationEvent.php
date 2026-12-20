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
 * Allows to modify the fields available to the TypoScript rendering of the quick navigation.
 * Replaces the hook "quickNavigationHook" of previous versions.
 */
final class ModifyQuickNavigationEvent
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public readonly string $documentRoot,
        public readonly string $document,
        private array $data,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function setData(array $data): void
    {
        $this->data = $data;
    }
}
