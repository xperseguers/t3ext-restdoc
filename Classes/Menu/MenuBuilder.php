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

use Causal\Restdoc\Utility\RestHelper;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Routing\RouterInterface;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Builds the entries of the menus of a documentation, in the format expected by HMENU (special = userfunction).
 */
class MenuBuilder
{
    /**
     * Table of contents of the current chapter.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toc(CurrentDocument $current): array
    {
        $toc = $current->reader->getTableOfContents(fn(string $document): string => $current->link($document));
        $data = $toc !== '' ? RestHelper::getMenuData(RestHelper::xmlstr_to_array($toc)) : [];
        if ($data !== []) {
            // Mark the first entry as 'active'
            $data[0]['ITEM_STATE'] = 'CUR';
        }

        return $data;
    }

    /**
     * Table of contents of the whole documentation.
     *
     * @return array<int, array<string, mixed>>
     */
    public function masterToc(CurrentDocument $current): array
    {
        $toc = $current->reader->getMasterTableOfContents();
        $data = $toc !== '' ? RestHelper::getMenuData(RestHelper::xmlstr_to_array($toc)) : [];
        RestHelper::processMasterTableOfContents($data, null, fn(string $document): string => $current->link($document));

        return $data;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function previous(CurrentDocument $current): array
    {
        return $this->neighbour($current, $current->reader->getPreviousDocument());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function next(CurrentDocument $current): array
    {
        return $this->neighbour($current, $current->reader->getNextDocument());
    }

    /**
     * @param array{title: string, link: string}|null $document
     * @return array<int, array<string, mixed>>
     */
    private function neighbour(CurrentDocument $current, ?array $document): array
    {
        if ($document === null) {
            return [];
        }

        return [[
            'title' => $document['title'],
            '_OVERRIDE_HREF' => $current->link($current->resolve($document['link'])),
        ]];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function breadcrumb(CurrentDocument $current, bool $showRoot, bool $withRootline): array
    {
        $reader = $current->reader;
        $isRoot = $reader->getDocument() === $reader->getDefaultFile() . '/';

        $data = [];
        foreach ($reader->getParentDocuments($showRoot) as $parent) {
            $data[] = [
                'title' => $parent['title'],
                '_OVERRIDE_HREF' => $parent['link'] === '/' ? $current->link('') : $current->link($current->resolve($parent['link'])),
            ];
        }
        $data[] = [
            'title' => $reader->getTitle(),
            '_OVERRIDE_HREF' => $current->link($isRoot ? '' : $reader->getDocument()),
            'ITEM_STATE' => 'CUR',
        ];

        if ($withRootline) {
            $prepend = $this->rootline($current->request);
            if ($prepend !== []) {
                $data = array_merge($prepend, $data);
                if ($isRoot) {
                    // We are at root, remove "current page" from the breadcrumb menu
                    array_pop($data);
                    $data[count($data) - 1]['ITEM_STATE'] = 'CUR';
                }
            }
        }

        return $data;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rootline(?ServerRequestInterface $request): array
    {
        $pageInformation = $request?->getAttribute('frontend.page.information');
        $site = $request?->getAttribute('site');
        if ($pageInformation === null || !$site instanceof Site) {
            return [];
        }

        $rootLine = array_values($pageInformation->getRootLine());
        // Make sure we start from the root of the website
        if (count($rootLine) > 1 && (int)$rootLine[0]['uid'] === $pageInformation->getId()) {
            $rootLine = array_reverse($rootLine);
        }

        $items = [];
        foreach ($rootLine as $page) {
            if ((int)$page['uid'] === 0) {
                continue;
            }
            $items[] = [
                'title' => $page['nav_title'] ?: $page['title'],
                '_OVERRIDE_HREF' => (string)$site->getRouter()->generateUri((int)$page['uid'], [], '', RouterInterface::ABSOLUTE_PATH),
            ];
        }

        return $items;
    }

    /**
     * Chapters recently updated, based on the modification time of their JSON file.
     *
     * @param list<string> $excludeChapters
     * @return array<int, array<string, mixed>>
     */
    public function updated(CurrentDocument $current, int $limit, int $maxAge, array $excludeChapters = []): array
    {
        $root = $current->documentRoot->absolutePath;
        $threshold = $maxAge > 0 ? time() - $maxAge : 0;
        $exclude = array_map(static fn(string $c): string => trim($c, '/'), $excludeChapters);
        // Never advertise technical pages
        $exclude = array_merge($exclude, ['genindex', 'search', 'searchindex', 'globalcontext']);

        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'fjson') {
                continue;
            }
            $chapter = substr($file->getPathname(), strlen($root), -strlen('.fjson'));
            if (in_array($chapter, $exclude, true) || str_starts_with($chapter, '_')) {
                continue;
            }
            $mtime = (int)$file->getMTime();
            if ($mtime > $threshold) {
                $files[$chapter] = $mtime;
            }
        }
        arsort($files);

        $data = [];
        foreach (array_slice($files, 0, max(0, $limit), true) as $chapter => $mtime) {
            $json = json_decode((string)file_get_contents($root . $chapter . '.fjson'), true);
            $data[] = [
                'title' => ($json['title'] ?? '') ?: '[no title]',
                '_OVERRIDE_HREF' => $current->link($chapter . '/'),
                'SYS_LASTCHANGED' => $mtime,
            ];
        }

        return $data;
    }

    /**
     * Fields available to the TypoScript rendering of the quick navigation.
     *
     * @return array<string, mixed>
     */
    public function quickNavigation(CurrentDocument $current, string $homeTitle, string $indexTitle): array
    {
        $reader = $current->reader;
        $previous = $reader->getPreviousDocument();
        $next = $reader->getNextDocument();
        $parents = $reader->getParentDocuments();

        $data = [
            'document' => rtrim($reader->getDocument(), '/') === $reader->getDefaultFile() ? '' : rtrim($reader->getDocument(), '/'),
            'home_title' => $homeTitle,
            'home_uri' => $current->link(''),
            'home_uri_absolute' => $current->link('', true),
        ];
        foreach (['previous' => $previous, 'next' => $next, 'parent' => $parents === [] ? null : end($parents)] as $key => $document) {
            if ($document === null) {
                continue;
            }
            $chapter = $current->resolve($document['link']);
            $data[$key . '_title'] = $document['title'];
            $data[$key . '_uri'] = $current->link($chapter);
            $data[$key . '_uri_absolute'] = $current->link($chapter, true);
        }
        if (is_file($current->documentRoot->absolutePath . 'genindex.fjson')) {
            $data['index_title'] = $indexTitle;
            $data['index_uri'] = $current->link('genindex/');
            $data['index_uri_absolute'] = $current->link('genindex/', true);
        }

        $sourceName = $reader->getSourceName();
        if ($current->settings?->publishSources && $sourceName !== '' && is_file($current->documentRoot->absolutePath . '_sources/' . $sourceName)) {
            $data['source_uri'] = $current->link('_sources/' . $sourceName);
            $data['source_uri_absolute'] = $current->link('_sources/' . $sourceName, true);
        }

        $data['has_source'] = (int)!empty($data['source_uri']);
        $data['has_previous'] = (int)!empty($data['previous_uri']);
        $data['has_next'] = (int)!empty($data['next_uri']);
        $data['has_parent'] = (int)!empty($data['parent_uri']);
        $data['has_index'] = (int)!empty($data['index_uri']);

        return $data;
    }
}
