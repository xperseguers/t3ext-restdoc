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
 * Allows to modify the entries of a menu (HMENU user function) before they are rendered.
 * Replaces the hook "makeMenuArrayHook" of previous versions.
 */
final class ModifyMenuEntriesEvent
{
    /**
     * @param string $type menu, master_menu, previous, next, breadcrumb, rootline_breadcrumb or updated
     * @param array<int, array<string, mixed>> $entries
     */
    public function __construct(
        public readonly string $type,
        public readonly string $documentRoot,
        public readonly string $document,
        private array $entries,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /**
     * @param array<int, array<string, mixed>> $entries
     */
    public function setEntries(array $entries): void
    {
        $this->entries = $entries;
    }
}
