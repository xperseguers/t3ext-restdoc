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

use Causal\Restdoc\Resource\DocumentRoot;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Routing\RouterInterface;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

/**
 * Single place building the URLs of the documentation, going through the site's router so that
 * the chapter shows up as a transparent part of the URL (and the route enhancer of the site decides how).
 */
class DocumentUrlBuilder
{
    public const PARAMETER_NAMESPACE = 'tx_restdoc_pi1';

    /**
     * Returns the URL of a chapter shown on a documentation page.
     *
     * @param string $chapter Chapter, e.g. "General/Introduction/Architecture", empty for the root document
     * @param array<string, mixed> $query Additional query parameters
     */
    public function buildForChapter(
        Site $site,
        SiteLanguage $language,
        int $pageId,
        string $chapter,
        string $defaultFile = 'index',
        array $query = [],
        string $fragment = '',
        bool $absolute = false
    ): string {
        $chapter = trim($chapter, '/');
        $parameters = $query;
        if ($chapter !== '' && strcasecmp($chapter, $defaultFile) !== 0) {
            $parameters[self::PARAMETER_NAMESPACE] = ['doc' => $chapter];
        }
        $parameters['_language'] = $language;

        return (string)$this->getRouter($site)->generateUri(
            $pageId,
            $parameters,
            $fragment,
            $absolute ? RouterInterface::ABSOLUTE_URL : RouterInterface::ABSOLUTE_PATH
        );
    }

    /**
     * Returns the URL of a link target produced by the Sphinx reader (see DocumentReference).
     *
     * @param int $pageId UID of the page showing the documentation, 0 for the current page
     */
    public function build(
        ServerRequestInterface $request,
        DocumentRoot $documentRoot,
        string $document,
        string $defaultFile = 'index',
        bool $absolute = false,
        int $pageId = 0
    ): string {
        $reference = DocumentReference::parse($document);

        if ($reference->type === DocumentReference::TYPE_MAIL) {
            return $reference->path;
        }

        /** @var Site $site */
        $site = $request->getAttribute('site');
        /** @var SiteLanguage $language */
        $language = $request->getAttribute('language', $site->getDefaultLanguage());

        if ($reference->type === DocumentReference::TYPE_ASSET) {
            $path = '/' . $documentRoot->relativePath . $reference->path;

            return $absolute ? rtrim((string)$site->getBase()->withPath('/'), '/') . $path : $path;
        }

        if ($pageId === 0) {
            $routing = $request->getAttribute('routing');
            $pageId = $routing instanceof PageArguments ? $routing->getPageId() : 0;
        }

        return $this->buildForChapter(
            $site,
            $language,
            $pageId,
            $reference->path,
            $defaultFile,
            $reference->query,
            $reference->fragment,
            $absolute
        );
    }

    /**
     * Returns a callback suitable for the Sphinx reader to generate links within a documentation.
     *
     * @return callable(string, bool=, int=): string
     */
    public function createLinkBuilder(ServerRequestInterface $request, DocumentRoot $documentRoot, string $defaultFile = 'index'): callable
    {
        return fn(string $document, bool $absolute = false, int $pageId = 0): string => $this->build(
            $request,
            $documentRoot,
            $document,
            $defaultFile,
            $absolute,
            $pageId
        );
    }

    private function getRouter(Site $site): RouterInterface
    {
        return $site->getRouter();
    }
}
