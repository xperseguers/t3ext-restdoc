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
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Renders the body of a chapter, delegating images and some tags to the TypoScript configuration
 * "plugin.tx_restdoc_pi1.setup.BODY".
 */
class BodyRenderer
{
    /**
     * @param callable $linkBuilder function (string $document, bool $absolute = false, int $rootPage = 0): string
     */
    public function render(
        SphinxJson $reader,
        PluginSettings $settings,
        ServerRequestInterface $request,
        callable $linkBuilder
    ): string {
        /** @var array<string, mixed> $renderingConfig */
        $renderingConfig = $settings->configuration['setup.']['BODY.'] ?? [];

        $body = $reader->getBody(
            $linkBuilder,
            fn(array $data): string => $this->processImage($data, $renderingConfig, $request),
            fn(string $tagName, string $raw, array $data): string => $this->processTag($tagName, $raw, $data, $renderingConfig, $request)
        );

        if (!empty($renderingConfig['stdWrap.'])) {
            $body = $this->createContentObject([], $request)->stdWrap($body, $renderingConfig['stdWrap.']);
        }

        return $body;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $renderingConfig
     */
    private function processImage(array $data, array $renderingConfig, ServerRequestInterface $request): string
    {
        if (empty($renderingConfig['image.']['renderObj'])) {
            return '<img src="/' . htmlspecialchars((string)($data['src'] ?? '')) . '" alt="' . htmlspecialchars((string)($data['alt'] ?? '')) . '" />';
        }

        return $this->createContentObject($data, $request)->cObjGetSingle(
            $renderingConfig['image.']['renderObj'],
            $renderingConfig['image.']['renderObj.'] ?? []
        );
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $renderingConfig
     */
    private function processTag(string $tagName, string $raw, array $data, array $renderingConfig, ServerRequestInterface $request): string
    {
        $tsKey = $tagName . '.';
        if (empty($renderingConfig[$tsKey]['renderObj.'])) {
            // Nothing to do
            return $raw;
        }

        return $this->createContentObject($data, $request)->cObjGetSingle(
            $renderingConfig[$tsKey]['renderObj'],
            $renderingConfig[$tsKey]['renderObj.']
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createContentObject(array $data, ServerRequestInterface $request): ContentObjectRenderer
    {
        $contentObject = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $contentObject->setRequest($request);
        $contentObject->start($data);

        return $contentObject;
    }
}
