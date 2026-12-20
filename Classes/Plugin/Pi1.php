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

namespace Causal\Restdoc\Plugin;

use Causal\Restdoc\Configuration\PluginSettings;
use Causal\Restdoc\Event\ModifyOutputEvent;
use Causal\Restdoc\Event\ModifyQuickNavigationEvent;
use Causal\Restdoc\Menu\CurrentDocument;
use Causal\Restdoc\Menu\MenuBuilder;
use Causal\Restdoc\Reader\SphinxJson;
use Causal\Restdoc\Rendering\BodyRenderer;
use Causal\Restdoc\Rendering\GenindexRenderer;
use Causal\Restdoc\Rendering\ReferencesRenderer;
use Causal\Restdoc\Resource\DocumentRoot;
use Causal\Restdoc\Resource\DocumentRootResolver;
use Causal\Restdoc\Resource\InvalidDocumentRootException;
use Causal\Restdoc\Routing\ChapterNormalizer;
use Causal\Restdoc\Routing\DocumentUrlBuilder;
use Causal\Restdoc\Search\SearchFormRenderer;
use Causal\Restdoc\Source\SourceResponseFactory;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Service\FlexFormService;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/**
 * Plugin "Sphinx Documentation Viewer Plugin".
 *
 * Entry point called by TypoScript (USER), either through the content element
 * (tt_content.restdoc_pi1) or directly from any TypoScript (e.g. page.headerData,
 * lib.*) with the same configuration (plugin.tx_restdoc_pi1).
 *
 * @category    Plugin
 * @author      Xavier Perseguers <xavier@causal.ch>
 * @copyright   Causal Sàrl
 * @license     http://www.gnu.org/copyleft/gpl.html
 */
class Pi1
{
    private ContentObjectRenderer $cObj;

    public function __construct(
        private readonly DocumentRootResolver $documentRootResolver,
        private readonly ChapterNormalizer $chapterNormalizer,
        private readonly FlexFormService $flexFormService,
        private readonly BodyRenderer $bodyRenderer,
        private readonly DocumentUrlBuilder $urlBuilder,
        private readonly CurrentDocument $currentDocument,
        private readonly MenuBuilder $menuBuilder,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly PageRenderer $pageRenderer,
        private readonly LanguageServiceFactory $languageServiceFactory,
        private readonly SearchFormRenderer $searchFormRenderer,
        private readonly GenindexRenderer $genindexRenderer,
        private readonly ReferencesRenderer $referencesRenderer,
        private readonly SourceResponseFactory $sourceResponseFactory,
        private readonly AssetCollector $assetCollector,
    ) {}

    public function setContentObjectRenderer(ContentObjectRenderer $cObj): void
    {
        $this->cObj = $cObj;
    }

    /**
     * @param string $content Content, as received from TypoScript
     * @param array<string, mixed> $conf Plugin configuration
     * @param ServerRequestInterface $request
     * @return string The content that is displayed on the website
     */
    #[AsAllowedCallable]
    public function main(string $content, array $conf, ServerRequestInterface $request): string
    {
        $settings = $this->createSettings($conf);

        try {
            $documentRoot = $this->documentRootResolver->resolve($settings->path);
        } catch (InvalidDocumentRootException $e) {
            return htmlspecialchars($e->getMessage());
        }

        $reader = $this->createReader($request, $settings, $documentRoot);
        if ($reader->getIndexEntries() !== null && !in_array($settings->mode, ['BODY', 'TITLE', 'FILENAME'], true)) {
            // The general index is shown, the menus, ... are the ones of the root document
            $reader = $this->loadReader($request, $settings, $documentRoot, '');
        }
        $linkBuilder = $this->urlBuilder->createLinkBuilder($request, $documentRoot, $settings->defaultFile);
        $this->currentDocument->set($reader, $documentRoot, $settings, $request, $linkBuilder);
        $output = $this->render($settings, $reader, $request, $documentRoot, $linkBuilder);
        $output = $this->eventDispatcher->dispatch(
            new ModifyOutputEvent($settings->mode, $documentRoot->absolutePath, $reader->getDocument(), $output)
        )->getOutput();

        $baseWrap = $settings->configuration['baseWrap.'] ?? null;
        if (is_array($baseWrap)) {
            return $this->cObj->stdWrap($output, $baseWrap);
        }
        if (in_array($settings->mode, ['TITLE', 'FILENAME'], true)) {
            return $output;
        }

        return '<div class="tx-restdoc-pi1">' . $output . '</div>';
    }

    private function render(PluginSettings $settings, SphinxJson $reader, ServerRequestInterface $request, DocumentRoot $documentRoot, callable $linkBuilder): string
    {
        return match ($settings->mode) {
            'BODY' => $reader->getIndexEntries() !== null
                ? $this->genindexRenderer->render($reader, $documentRoot, $this->getLabel($request, 'index_title', 'Index'), $linkBuilder)
                : $this->renderBody($settings, $reader, $request, $linkBuilder),
            'SEARCH' => $this->searchFormRenderer->render($settings, $documentRoot, $request),
            'TOC', 'MASTER_TOC', 'BREADCRUMB', 'RECENT' => $this->renderTypoScript($settings, $settings->mode),
            'QUICK_NAVIGATION' => $this->renderQuickNavigation($settings, $reader, $documentRoot, $request),
            'REFERENCES' => $this->referencesRenderer->render($reader, $linkBuilder, $settings),
            'TITLE' => $reader->getIndexEntries() !== null ? $this->getLabel($request, 'index_title', 'Index') : $reader->getTitle(),
            'FILENAME' => $reader->getJsonFilename(),
            default => '',
        };
    }

    private function renderBody(PluginSettings $settings, SphinxJson $reader, ServerRequestInterface $request, callable $linkBuilder): string
    {
        if ((bool)(int)($settings->configuration['highlightSearchTerms'] ?? 1)) {
            // Highlights the terms searched for (see mode SEARCH), the script is deferred and tiny
            $this->assetCollector->addJavaScript('restdoc_' . md5(SearchFormRenderer::SCRIPT), SearchFormRenderer::SCRIPT, ['defer' => 'defer']);
        }

        return $this->bodyRenderer->render($reader, $settings, $request, $linkBuilder);
    }

    /**
     * Modes entirely rendered by TypoScript (setup.<MODE>.renderObj), the menus being provided by MenuProvider.
     */
    private function renderTypoScript(PluginSettings $settings, string $mode): string
    {
        $config = $settings->configuration['setup.'][$mode . '.'] ?? [];
        if (empty($config['renderObj'])) {
            return '';
        }

        return $this->cObj->cObjGetSingle($config['renderObj'], $config['renderObj.'] ?? []);
    }

    private function renderQuickNavigation(PluginSettings $settings, SphinxJson $reader, DocumentRoot $documentRoot, ServerRequestInterface $request): string
    {
        $data = $this->menuBuilder->quickNavigation(
            $this->currentDocument,
            $this->getLabel($request, 'home_title', 'Home'),
            $this->getLabel($request, 'index_title', 'Index')
        );
        $event = $this->eventDispatcher->dispatch(new ModifyQuickNavigationEvent($documentRoot->absolutePath, $reader->getDocument(), $data));
        $data = $event->getData();

        if ($settings->addHeadPagination) {
            foreach (['parent' => 'top', 'previous' => 'prev', 'next' => 'next'] as $key => $rel) {
                if (!empty($data['has_' . $key])) {
                    $this->pageRenderer->addHeaderData(sprintf(
                        '<link rel="%s" title="%s" href="%s" />',
                        $rel,
                        htmlspecialchars((string)$data[$key . '_title']),
                        htmlspecialchars((string)$data[$key . '_uri_absolute'])
                    ));
                }
            }
        }

        $config = $settings->configuration['setup.']['QUICK_NAVIGATION.'] ?? [];
        if (empty($config['renderObj'])) {
            return '';
        }
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);
        $cObj->start($data);

        return $cObj->cObjGetSingle($config['renderObj'], $config['renderObj.'] ?? []);
    }

    private function createReader(ServerRequestInterface $request, PluginSettings $settings, DocumentRoot $documentRoot): SphinxJson
    {
        $parameters = $request->getQueryParams()['tx_restdoc_pi1'] ?? [];
        $requested = is_array($parameters) ? (string)($parameters['doc'] ?? '') : '';
        $chapter = $this->chapterNormalizer->normalize($requested, $settings->defaultFile);
        if ($chapter === null) {
            $this->throwNotFound($request, 'Invalid document.');
        }

        if (str_starts_with($chapter->chapter, '_sources/')) {
            $response = $settings->publishSources ? $this->sourceResponseFactory->create($request, $documentRoot, $chapter->chapter) : null;
            if ($response === null) {
                $this->throwNotFound($request, 'The requested source does not exist.');
            }
            throw new PropagateResponseException($response, 1766241101);
        }

        $reader = $this->loadReader($request, $settings, $documentRoot, $chapter->chapter);

        if (!$chapter->isCanonical) {
            // Legacy URL (separators "|" or "\", explicit root document, ".html", trailing slash, ...)
            $this->redirectToCanonicalUrl($request, $settings, $chapter->chapter);
        }

        return $reader;
    }

    private function getLabel(ServerRequestInterface $request, string $key, string $default): string
    {
        $languageService = $this->languageServiceFactory->createFromSiteLanguage($request->getAttribute('language'));

        return $languageService->sL('LLL:EXT:restdoc/Resources/Private/Language/locallang.xlf:' . $key) ?: $default;
    }

    private function loadReader(ServerRequestInterface $request, PluginSettings $settings, DocumentRoot $documentRoot, string $chapter): SphinxJson
    {
        $reader = GeneralUtility::makeInstance(SphinxJson::class)
            ->setPath($documentRoot->absolutePath)
            ->setPublicPath($documentRoot->publicPath)
            ->setDefaultFile($settings->defaultFile)
            ->setKeepPermanentLinks($settings->showPermanentLink)
            ->setDocument($chapter === '' ? $settings->defaultFile . '/' : $chapter . '/');

        try {
            $reader->load();
        } catch (\RuntimeException $e) {
            $this->throwNotFound($request, 'The requested documentation chapter does not exist.');
        }

        return $reader;
    }

    /**
     * @return never
     */
    private function redirectToCanonicalUrl(ServerRequestInterface $request, PluginSettings $settings, string $chapter): never
    {
        /** @var Site $site */
        $site = $request->getAttribute('site');
        /** @var SiteLanguage $language */
        $language = $request->getAttribute('language', $site->getDefaultLanguage());
        $routing = $request->getAttribute('routing');

        // Keep the other parameters, if any (the chapter and the technical ones are part of the URL itself)
        $query = array_diff_key($request->getQueryParams(), array_flip(['tx_restdoc_pi1', 'id', 'type', 'cHash']));

        $url = $this->urlBuilder->buildForChapter(
            $site,
            $language,
            $routing instanceof PageArguments ? $routing->getPageId() : 0,
            $chapter,
            $settings->defaultFile,
            $query
        );

        throw new PropagateResponseException(new RedirectResponse($url, 301), 1766241102);
    }

    /**
     * @return never
     */
    private function throwNotFound(ServerRequestInterface $request, string $message): never
    {
        $response = GeneralUtility::makeInstance(ErrorController::class)->pageNotFoundAction($request, $message);
        throw new PropagateResponseException($response, 1766241100);
    }

    /**
     * @param array<string, mixed> $conf
     */
    private function createSettings(array $conf): PluginSettings
    {
        foreach (PluginSettings::STDWRAP_KEYS as $key) {
            if (isset($conf[$key . '.'])) {
                $conf[$key] = $this->cObj->stdWrap($conf[$key] ?? '', $conf[$key . '.']);
                unset($conf[$key . '.']);
            }
        }

        $flexForm = [];
        $xml = $this->cObj->data['pi_flexform'] ?? '';
        if (is_string($xml) && $xml !== '') {
            $flexForm = $this->flexFormService->convertFlexFormContentToArray($xml);
        }

        return PluginSettings::fromArray($conf, $flexForm);
    }
}
