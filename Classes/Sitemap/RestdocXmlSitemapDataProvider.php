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

namespace Causal\Restdoc\Sitemap;

use Causal\Restdoc\Reader\ChapterLister;
use Causal\Restdoc\Resource\DocumentRootResolver;
use Causal\Restdoc\Resource\InvalidDocumentRootException;
use Causal\Restdoc\Routing\DocumentUrlBuilder;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Seo\XmlSitemap\AbstractXmlSitemapDataProvider;

/**
 * Adds the chapters of a documentation to the XML sitemap of EXT:seo (they are no TYPO3 pages, thus not part of the
 * "pages" sitemap), e.g.
 *
 *   plugin.tx_seo.config.xmlSitemap.sitemaps.restdocEnglish {
 *       provider = Causal\Restdoc\Sitemap\RestdocXmlSitemapDataProvider
 *       config {
 *           path = fileadmin/_rest/lionsbase/en/
 *           # UID of the page showing the documentation
 *           pageId = 906
 *           # defaultFile = index
 *           # comma-separated list of chapters to exclude
 *           # excludeChapters = Webmaster/Index
 *       }
 *   }
 *
 * EXT:seo is optional, this class is only loaded when configured as provider of a sitemap.
 */
class RestdocXmlSitemapDataProvider extends AbstractXmlSitemapDataProvider
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(ServerRequestInterface $request, string $key, array $config = [], ?ContentObjectRenderer $cObj = null)
    {
        parent::__construct($request, $key, $config, $cObj);
        $this->generateItems();
    }

    protected function generateItems(): void
    {
        try {
            $documentRoot = GeneralUtility::makeInstance(DocumentRootResolver::class)->resolve((string)($this->config['path'] ?? ''));
        } catch (InvalidDocumentRootException) {
            return;
        }

        $chapters = GeneralUtility::makeInstance(ChapterLister::class)->list(
            $documentRoot,
            GeneralUtility::trimExplode(',', (string)($this->config['excludeChapters'] ?? ''), true)
        );
        foreach ($chapters as $chapter => $lastModified) {
            $this->items[] = ['data' => ['chapter' => $chapter], 'lastMod' => $lastModified];
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function defineUrl(array $data): array
    {
        /** @var Site $site */
        $site = $this->request->getAttribute('site');
        /** @var SiteLanguage $language */
        $language = $this->request->getAttribute('language', $site->getDefaultLanguage());
        $pageId = (int)($this->config['pageId'] ?? $this->request->getAttribute('frontend.page.information')->getId());

        $data['loc'] = GeneralUtility::makeInstance(DocumentUrlBuilder::class)->buildForChapter(
            $site,
            $language,
            $pageId,
            (string)$data['data']['chapter'],
            (string)($this->config['defaultFile'] ?? 'index'),
            [],
            '',
            true
        );

        return $data;
    }
}
