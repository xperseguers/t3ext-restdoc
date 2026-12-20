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

namespace Causal\Restdoc\Rendering;

use Causal\Restdoc\Reader\SphinxJson;
use Causal\Restdoc\Resource\DocumentRoot;

/**
 * Renders the general index ("genindex") of a documentation.
 */
class GenindexRenderer
{
    /**
     * @param callable $linkBuilder function (string $document, bool $absolute = false, int $rootPage = 0): string
     */
    public function render(SphinxJson $reader, DocumentRoot $documentRoot, string $title, callable $linkBuilder): string
    {
        $jumpBox = [];
        $categories = [];

        foreach ($reader->getIndexEntries() ?? [] as $group) {
            $category = (string)$group[0];
            $anchor = 'tx-restdoc-index-' . htmlspecialchars($category);

            $jumpBox[] = '<a href="#' . $anchor . '"><strong>' . htmlspecialchars($category) . '</strong></a>';
            $categories[] = '<h2 id="' . $anchor . '">' . htmlspecialchars($category) . '</h2>' . "\n"
                . '<div class="tx-restdoc-genindextable">' . "\n"
                . $this->renderEntries($group[1], $linkBuilder)
                . '</div>' . "\n";
        }

        return '<h1>' . htmlspecialchars($title) . '</h1>' . "\n"
            . '<div class="tx-restdoc-genindex-jumpbox">' . implode(' | ', $jumpBox) . '</div>' . "\n"
            . implode("\n", $categories);
    }

    /**
     * @param array<int, array{0: string, 1: array{0: array<int, array{0: string, 1: string}>, 1: array<int, array{0: string, 1: array<int, array{0: string, 1: string}>}>}}> $entries
     */
    private function renderEntries(array $entries, callable $linkBuilder): string
    {
        $output = '<dl>' . "\n";
        foreach ($entries as [$term, $details]) {
            [$links, $subEntries] = $details + [[], []];
            $output .= '<dt>' . $this->renderTerm((string)$term, $links, $linkBuilder) . '</dt>' . "\n";
            if ($subEntries !== []) {
                $output .= '<dd><dl>' . "\n";
                foreach ($subEntries as [$subTerm, $subLinks]) {
                    $output .= '<dt>' . $this->renderTerm((string)$subTerm, $subLinks, $linkBuilder) . '</dt>' . "\n";
                }
                $output .= '</dl></dd>' . "\n";
            }
        }

        return $output . '</dl>' . "\n";
    }

    /**
     * @param array<int, array{0: string, 1: string}> $links Pairs of "main" flag and relative link
     */
    private function renderTerm(string $term, array $links, callable $linkBuilder): string
    {
        if ($links === []) {
            return htmlspecialchars($term);
        }

        $output = [];
        foreach ($links as $i => [$flag, $target]) {
            $label = $i === 0 ? htmlspecialchars($term) : '[' . $i . ']';
            if ($flag === 'main') {
                $label = '<strong>' . $label . '</strong>';
            }
            // Links are relative to a chapter, e.g. "../General/Introduction/Architecture/#index-2"
            $url = $linkBuilder(str_starts_with($target, '../') ? substr($target, 3) : $target);
            $output[] = '<a href="' . htmlspecialchars($url) . '">' . $label . '</a>';
        }

        return implode(', ', $output);
    }
}
