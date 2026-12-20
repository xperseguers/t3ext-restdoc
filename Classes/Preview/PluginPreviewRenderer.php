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

namespace Causal\Restdoc\Preview;

use Causal\Restdoc\Resource\DocumentRootResolver;
use Causal\Restdoc\Resource\InvalidDocumentRootException;
use TYPO3\CMS\Backend\Preview\StandardContentPreviewRenderer;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\Core\Service\FlexFormService;

/**
 * Summary of the configuration of the plugin in the page module: mode, documentation (with a warning if it cannot
 * be found) and, when relevant, the page showing the documentation.
 */
class PluginPreviewRenderer extends StandardContentPreviewRenderer
{
    private const LABELS = 'LLL:EXT:restdoc/Resources/Private/Language/locallang_db.xlf:';

    public function __construct(
        private readonly DocumentRootResolver $documentRootResolver,
        private readonly FlexFormService $flexFormService,
    ) {}

    public function renderPageModulePreviewContent(GridColumnItem $item): string
    {
        $languageService = $this->getLanguageService();
        $settings = $this->getSettings($item);

        $rows = [];

        $mode = (string)($settings['mode'] ?? '');
        $rows[] = $this->row(
            $languageService->sL(self::LABELS . 'pi_flexform.mode'),
            $mode === ''
                ? $this->badge('danger', $languageService->sL(self::LABELS . 'preview.mode.empty'))
                : htmlspecialchars($languageService->sL(self::LABELS . 'pi_flexform.mode.' . $mode) ?: $mode)
        );

        $rows[] = $this->row($languageService->sL(self::LABELS . 'pi_flexform.path'), $this->describePath((string)($settings['path'] ?? '')));

        if (in_array($mode, ['REFERENCES', 'SEARCH'], true)) {
            $rootPage = (int)($settings['rootPage'] ?? 0);
            $page = $rootPage > 0 ? BackendUtility::getRecord('pages', $rootPage, 'uid,title') : null;
            $rows[] = $this->row(
                $languageService->sL(self::LABELS . 'pi_flexform.rootPage'),
                $page === null
                    ? $this->badge('info', $languageService->sL(self::LABELS . 'preview.rootPage.empty'))
                    : htmlspecialchars((string)$page['title']) . ' [' . $rootPage . ']'
            );
        }

        return '<strong>' . htmlspecialchars($languageService->sL(self::LABELS . 'tt_content.list_type_pi1')) . '</strong>'
            . '<table class="table table-sm mt-3 mb-0">' . implode("\n", $rows) . '</table>';
    }

    private function describePath(string $path): string
    {
        $languageService = $this->getLanguageService();
        if ($path === '') {
            return $this->badge('danger', $languageService->sL(self::LABELS . 'preview.path.empty'));
        }

        try {
            $this->documentRootResolver->resolve($path);
        } catch (InvalidDocumentRootException $e) {
            return htmlspecialchars($path) . '<br>' . $this->badge('danger', htmlspecialchars($e->getMessage()), false);
        }

        return htmlspecialchars($path);
    }

    /**
     * @return array<string, mixed>
     */
    private function getSettings(GridColumnItem $item): array
    {
        // TYPO3 v14 returns an object for the record, but still gives access to the raw one
        $row = is_callable([$item, 'getRow']) ? call_user_func([$item, 'getRow']) : $item->getRecord();
        $xml = (string)($row['pi_flexform'] ?? '');

        return $xml === '' ? [] : $this->flexFormService->convertFlexFormContentToArray($xml);
    }

    private function row(string $label, string $content): string
    {
        return '<tr><td class="align-top">' . htmlspecialchars($label) . '</td><td class="align-top" style="font-weight: bold">'
            . $content . '</td></tr>';
    }

    private function badge(string $type, string $text, bool $escape = true): string
    {
        return '<span class="badge badge-' . $type . '">' . ($escape ? htmlspecialchars($text) : $text) . '</span>';
    }
}
