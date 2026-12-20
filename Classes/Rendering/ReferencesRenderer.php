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

use Causal\Restdoc\Configuration\PluginSettings;
use Causal\Restdoc\Reader\SphinxJson;

/**
 * Renders the table of the references (":ref:`name`") available in a documentation, to be used by authors of other
 * documentations or contents linking to it.
 */
class ReferencesRenderer
{
    /**
     * @param callable $linkBuilder function (string $document, bool $absolute = false, int $rootPage = 0): string
     */
    public function render(SphinxJson $reader, callable $linkBuilder, PluginSettings $settings): string
    {
        try {
            $references = $reader->getReferences();
        } catch (\RuntimeException $e) {
            return 'ERROR: ' . htmlspecialchars($e->getMessage());
        }

        $output = ['<ul class="tx-restdoc-references">'];
        foreach ($references as $chapter => $chapterReferences) {
            $entries = [];
            foreach ($chapterReferences as $reference) {
                $link = $linkBuilder($reference['link'], false, $settings->rootPage);
                $entries[] = '<dt><a href="' . htmlspecialchars($link) . '">:ref:`' . htmlspecialchars($reference['name']) . '`</a></dt>';
                $entries[] = '<dd>' . htmlspecialchars($reference['title']) . '</dd>';
            }
            if ($entries !== []) {
                $output[] = '<li>' . htmlspecialchars($chapter === '' ? $settings->defaultFile : (string)$chapter) . ' <dl>';
                $output = array_merge($output, $entries);
                $output[] = '</dl></li>';
            }
        }
        $output[] = '</ul>';

        return implode("\n", $output);
    }
}
