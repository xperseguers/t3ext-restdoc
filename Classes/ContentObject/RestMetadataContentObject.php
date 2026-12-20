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

namespace Causal\Restdoc\ContentObject;

use Causal\Restdoc\Resource\DocumentRootResolver;
use Causal\Restdoc\Resource\InvalidDocumentRootException;
use Causal\Restdoc\Utility\RestHelper;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\AbstractContentObject;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Content object REST_METADATA: gives access to the metadata of a Sphinx project (file "globalcontext.json", e.g. "project",
 * "copyright", "release", "sphinx_version", ...) as fields of the stdWrap.
 *
 *   lib.footer = REST_METADATA
 *   lib.footer {
 *       path = fileadmin/_rest/lionsbase/en/
 *       field = copyright
 *   }
 */
class RestMetadataContentObject extends AbstractContentObject
{
    public function __construct(private readonly DocumentRootResolver $documentRootResolver) {}

    /**
     * @param array<string, mixed> $conf
     */
    public function render($conf = []): string
    {
        if (isset($conf['path.'])) {
            $conf['path'] = $this->cObj->stdWrap($conf['path'] ?? '', $conf['path.']);
            unset($conf['path.']);
        }

        try {
            $documentRoot = $this->documentRootResolver->resolve((string)($conf['path'] ?? ''));
        } catch (InvalidDocumentRootException) {
            return '';
        }

        $data = RestHelper::getMetadata($documentRoot->absolutePath);
        if ($data === []) {
            return '';
        }

        $contentObject = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $contentObject->setRequest($this->request);
        $contentObject->start($data);

        return $contentObject->stdWrap('', $conf);
    }
}
