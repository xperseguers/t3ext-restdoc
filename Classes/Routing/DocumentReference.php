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
 * Parsed form of a link target as produced by the Sphinx reader, e.g.
 * "General/Introduction/Architecture/#overview", "genindex/?q=foo", "_images/overview.png" or "mailto:john@example.com".
 */
final class DocumentReference
{
    public const TYPE_CHAPTER = 'chapter';
    public const TYPE_ASSET = 'asset';
    public const TYPE_MAIL = 'mail';

    /**
     * @param string $path Chapter without trailing slash (empty for the current/root document), asset path or email link
     * @param array<string, mixed> $query Additional query parameters
     */
    public function __construct(
        public readonly string $type,
        public readonly string $path,
        public readonly array $query = [],
        public readonly string $fragment = '',
    ) {}

    public static function parse(string $document): self
    {
        if (str_starts_with($document, 'mailto:')) {
            return new self(self::TYPE_MAIL, $document);
        }

        $fragment = '';
        if (($pos = strrpos($document, '#')) !== false) {
            $fragment = substr($document, $pos + 1);
            $document = substr($document, 0, $pos);
        }
        $query = [];
        if (($pos = strrpos($document, '?')) !== false) {
            parse_str(str_replace('&amp;', '&', urldecode(substr($document, $pos + 1))), $query);
            $document = substr($document, 0, $pos);
        }

        $isAsset = str_starts_with($document, '_downloads/') || str_starts_with($document, '_images/');
        if (!$isAsset && str_ends_with($document, '.html')) {
            $document = substr($document, 0, -5);
        }

        return new self(
            $isAsset ? self::TYPE_ASSET : self::TYPE_CHAPTER,
            $isAsset ? $document : trim($document, '/'),
            $query,
            $fragment
        );
    }
}
