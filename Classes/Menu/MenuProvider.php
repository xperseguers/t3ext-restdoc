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

namespace Causal\Restdoc\Menu;

use Causal\Restdoc\Event\ModifyMenuEntriesEvent;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Provides the entries of the menus of a documentation to HMENU, e.g.
 *
 *   special = userfunction
 *   special.userFunc = Causal\Restdoc\Menu\MenuProvider->makeMenuArray
 *   special.userFunc.type = menu
 *
 * Supported types: menu, master_menu, previous, next, breadcrumb, rootline_breadcrumb, updated.
 */
class MenuProvider
{
    private ?ContentObjectRenderer $cObj = null;

    public function __construct(
        private readonly CurrentDocument $current,
        private readonly MenuBuilder $menuBuilder,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    public function setContentObjectRenderer(ContentObjectRenderer $cObj): void
    {
        $this->cObj = $cObj;
    }

    /**
     * @param array<string, mixed> $conf
     * @return array<int, array<string, mixed>>
     */
    #[AsAllowedCallable]
    public function makeMenuArray(string $content, array $conf): array
    {
        if (!$this->current->isAvailable()) {
            return [];
        }

        $userFunc = $conf['userFunc.'] ?? [];
        $type = (string)($userFunc['type'] ?? 'menu');

        $data = match ($type) {
            'menu' => $this->menuBuilder->toc($this->current),
            'master_menu' => $this->menuBuilder->masterToc($this->current),
            'previous' => $this->menuBuilder->previous($this->current),
            'next' => $this->menuBuilder->next($this->current),
            'breadcrumb', 'rootline_breadcrumb' => $this->menuBuilder->breadcrumb(
                $this->current,
                (bool)(int)($userFunc['showRoot'] ?? 0),
                $type === 'rootline_breadcrumb'
            ),
            'updated' => $this->menuBuilder->updated(
                $this->current,
                MathUtility::forceIntegerInRange((int)($userFunc['limit'] ?? 10), 0, 100),
                (int)$this->calc((string)($userFunc['maxAge'] ?? '0')),
                GeneralUtility::trimExplode(',', (string)($userFunc['excludeChapters'] ?? ''), true)
            ),
            default => [],
        };

        $event = $this->eventDispatcher->dispatch(new ModifyMenuEntriesEvent(
            $type,
            $this->current->documentRoot->absolutePath,
            $this->current->reader->getDocument(),
            $data
        ));

        return $this->normalize($event->getEntries());
    }

    /**
     * HMENU handles every entry as a page record, make sure it has what the TYPO3 core requires from it.
     *
     * @param array<int, array<string, mixed>> $entries
     * @return array<int, array<string, mixed>>
     */
    private function normalize(array $entries): array
    {
        foreach ($entries as &$entry) {
            $entry += $this->getPageDefaults();
            if (isset($entry['_SUB_MENU']) && is_array($entry['_SUB_MENU'])) {
                $entry['_SUB_MENU'] = $this->normalize($entry['_SUB_MENU']);
            }
        }

        return $entries;
    }

    private function calc(string $expression): int
    {
        return (int)($this->cObj !== null ? $this->cObj->calc($expression) : $expression);
    }

    /**
     * @return array<string, int|string>
     */
    private function getPageDefaults(): array
    {
        static $defaults;
        if ($defaults === null) {
            $defaults = ['uid' => 0, 'pid' => 0, 'doktype' => 1, 'sorting' => 0];
            $ctrl = $GLOBALS['TCA']['pages']['ctrl'] ?? [];
            $fields = [
                $ctrl['crdate'] ?? 'crdate',
                $ctrl['tstamp'] ?? 'tstamp',
                $ctrl['delete'] ?? 'deleted',
                $ctrl['languageField'] ?? 'sys_language_uid',
                $ctrl['transOrigPointerField'] ?? 'l10n_parent',
                $ctrl['editlock'] ?? 'editlock',
                't3ver_oid',
                't3ver_wsid',
                't3ver_state',
                't3ver_stage',
            ];
            foreach ($ctrl['enablecolumns'] ?? [] as $field) {
                $fields[] = $field;
            }
            foreach ($fields as $field) {
                $defaults[$field] = 0;
            }
            foreach ([$ctrl['descriptionColumn'] ?? 'rowDescription', $ctrl['transOrigDiffSourceField'] ?? 'l10n_diffsource', 'fe_group', 'title'] as $field) {
                $defaults[$field] = '';
            }
        }

        return $defaults;
    }
}
