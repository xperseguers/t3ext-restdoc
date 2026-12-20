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

namespace Causal\Restdoc\Resource;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\LinkHandling\LinkService;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Resource\StorageRepository;

/**
 * Turns the configured documentation root into a safe, existing directory.
 *
 * Supported notations:
 * - a plain path relative to the public path (the format used by most installations), e.g. "fileadmin/_rest/manual/"
 * - "t3://folder?storage=1&identifier=/_rest/manual/" (link field)
 * - "file:1:/_rest/manual/" (legacy FAL notation)
 */
class DocumentRootResolver
{
    public function __construct(
        private readonly LinkService $linkService,
        private readonly StorageRepository $storageRepository,
        private readonly ?string $publicPath = null,
    ) {}

    /**
     * @throws InvalidDocumentRootException
     */
    public function resolve(string $path): DocumentRoot
    {
        $path = trim($path);
        if ($path === '') {
            throw new InvalidDocumentRootException('No documentation root configured.', 1766241001);
        }

        $publicPath = $this->getPublicPath();
        if (str_starts_with($path, 't3://')) {
            $absolute = $this->resolveLink($path, $publicPath);
        } elseif (preg_match('/^file:(\d+):(.*)$/', $path, $matches)) {
            $storage = $this->storageRepository->findByUid((int)$matches[1]);
            if ($storage === null) {
                throw new InvalidDocumentRootException('Unknown storage in documentation root: ' . $path, 1766241002);
            }
            $absolute = $this->getStorageBasePath($storage, $publicPath) . '/' . ltrim($matches[2], '/');
        } else {
            $this->assertSafeRelativePath($path);
            $absolute = $publicPath . ltrim($path, '/');
        }

        return $this->createDocumentRoot($absolute, $publicPath);
    }

    private function resolveLink(string $path, string $publicPath): string
    {
        try {
            $data = $this->linkService->resolveByStringRepresentation($path);
        } catch (\Exception $e) {
            throw new InvalidDocumentRootException('Invalid documentation root: ' . $path, 1766241003, $e);
        }
        $folder = $data['folder'] ?? null;
        if (($data['type'] ?? '') !== 'folder' || !$folder instanceof Folder) {
            throw new InvalidDocumentRootException('The documentation root must be a folder: ' . $path, 1766241004);
        }

        return $this->getStorageBasePath($folder->getStorage(), $publicPath) . '/' . ltrim($folder->getIdentifier(), '/');
    }

    private function getStorageBasePath(ResourceStorage $storage, string $publicPath): string
    {
        if ($storage->getDriverType() !== 'Local') {
            throw new InvalidDocumentRootException('Access to the documentation requires an unsupported driver: ' . $storage->getDriverType(), 1365688549);
        }
        $configuration = $storage->getConfiguration();
        $basePath = rtrim((string)($configuration['basePath'] ?? ''), '/');
        if (($configuration['pathType'] ?? 'relative') === 'relative') {
            $basePath = rtrim($publicPath, '/') . '/' . ltrim($basePath, '/');
        }

        return $basePath;
    }

    private function assertSafeRelativePath(string $path): void
    {
        if ($path[0] === '/' || str_contains($path, "\0") || str_contains($path, '\\') || preg_match('#(^|/)\.\.(/|$)#', $path)) {
            throw new InvalidDocumentRootException('Invalid documentation root: ' . $path, 1766241005);
        }
    }

    private function createDocumentRoot(string $absolute, string $publicPath): DocumentRoot
    {
        $real = realpath($absolute);
        $publicReal = realpath($publicPath);
        if ($real === false || $publicReal === false || !is_dir($real)) {
            throw new InvalidDocumentRootException('Documentation root not found.', 1766241006);
        }
        $publicReal = rtrim($publicReal, '/') . '/';
        $real = rtrim($real, '/') . '/';
        if (!str_starts_with($real, $publicReal)) {
            throw new InvalidDocumentRootException('The documentation root must be located inside the public path.', 1766241007);
        }

        return new DocumentRoot($real, substr($real, strlen($publicReal)), $publicReal);
    }

    private function getPublicPath(): string
    {
        return rtrim($this->publicPath ?? Environment::getPublicPath(), '/') . '/';
    }
}
