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

namespace Causal\Restdoc\Configuration;

/**
 * Effective settings of the plugin: TypoScript configuration overlaid by the FlexForm of the content element.
 */
final class PluginSettings
{
    public const MODES = [
        'BODY',
        'TOC',
        'MASTER_TOC',
        'RECENT',
        'TITLE',
        'QUICK_NAVIGATION',
        'BREADCRUMB',
        'REFERENCES',
        'FILENAME',
        'SEARCH',
    ];

    /**
     * Keys of the TypoScript configuration on which stdWrap is applied before use.
     */
    public const STDWRAP_KEYS = [
        'path',
        'defaultFile',
        'mode',
        'rootPage',
        'showPermanentLink',
        'documentStructureMaxDocuments',
        'advertiseSphinx',
        'addHeadPagination',
        'publishSources',
    ];

    /**
     * @param array<string, mixed> $configuration The complete (stdWrap-processed) TypoScript configuration, including "setup."
     */
    public function __construct(
        public readonly string $path,
        public readonly string $defaultFile,
        public readonly string $mode,
        public readonly int $rootPage,
        public readonly bool $showPermanentLink,
        public readonly int $documentStructureMaxDocuments,
        public readonly bool $advertiseSphinx,
        public readonly bool $addHeadPagination,
        public readonly bool $publishSources,
        public readonly array $configuration = [],
    ) {}

    /**
     * @param array<string, mixed> $configuration TypoScript configuration (stdWrap already applied on STDWRAP_KEYS)
     * @param array<string, mixed> $flexForm Flattened FlexForm values, non-empty values override the TypoScript
     */
    public static function fromArray(array $configuration, array $flexForm = []): self
    {
        foreach ($flexForm as $key => $value) {
            if (is_scalar($value) && trim((string)$value) !== '') {
                $configuration[$key] = (string)$value;
            }
        }

        $mode = strtoupper(trim((string)($configuration['mode'] ?? '')));
        if (!in_array($mode, self::MODES, true)) {
            $mode = '';
        }
        // The page showing the documentation is only meaningful in some modes
        $rootPage = in_array($mode, ['REFERENCES', 'SEARCH'], true) ? (int)($configuration['rootPage'] ?? 0) : 0;
        $maxDocuments = max(1, min(9999, (int)($configuration['documentStructureMaxDocuments'] ?? 50)));

        return new self(
            trim((string)($configuration['path'] ?? '')),
            trim((string)($configuration['defaultFile'] ?? '')) ?: 'Index',
            $mode,
            $rootPage,
            (bool)(int)($configuration['showPermanentLink'] ?? 0),
            $maxDocuments,
            (bool)(int)($configuration['advertiseSphinx'] ?? 1),
            (bool)(int)($configuration['addHeadPagination'] ?? 1),
            (bool)(int)($configuration['publishSources'] ?? 1),
            $configuration
        );
    }
}
