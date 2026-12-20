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

use Causal\Restdoc\Configuration\PluginSettings;
use Causal\Restdoc\Reader\SphinxJson;
use Causal\Restdoc\Resource\DocumentRoot;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Documentation being rendered by the plugin, shared with the services that cannot receive it as argument
 * (e.g. the HMENU user function). Set by the plugin right before rendering a mode.
 */
final class CurrentDocument
{
    public ?SphinxJson $reader = null;
    public ?DocumentRoot $documentRoot = null;
    public ?PluginSettings $settings = null;
    public ?ServerRequestInterface $request = null;
    /** @var callable(string, bool=, int=): string|null */
    public $linkBuilder;

    public function set(
        SphinxJson $reader,
        DocumentRoot $documentRoot,
        PluginSettings $settings,
        ServerRequestInterface $request,
        callable $linkBuilder
    ): void {
        $this->reader = $reader;
        $this->documentRoot = $documentRoot;
        $this->settings = $settings;
        $this->request = $request;
        $this->linkBuilder = $linkBuilder;
    }

    public function isAvailable(): bool
    {
        return $this->reader !== null && $this->linkBuilder !== null && $this->documentRoot !== null;
    }

    public function link(string $document, bool $absolute = false): string
    {
        return $this->linkBuilder === null ? '' : ($this->linkBuilder)($document, $absolute);
    }

    /**
     * Resolves a link relative to the current document, as found in "prev", "next" or "parents" of a Sphinx
     * JSON file (e.g. "../Overview/"), to a chapter relative to the document root (e.g. "General/Overview/").
     */
    public function resolve(string $relativeLink): string
    {
        $segments = $this->reader === null
            ? []
            : array_values(array_filter(explode('/', $this->reader->getDocument()), static fn(string $s): bool => $s !== ''));
        if ($segments === [$this->reader?->getDefaultFile()]) {
            $segments = [];
        }
        foreach (explode('/', $relativeLink) as $part) {
            if ($part === '..') {
                array_pop($segments);
            } elseif ($part !== '' && $part !== '.') {
                $segments[] = $part;
            }
        }

        return $segments === [] ? '' : implode('/', $segments) . '/';
    }
}
