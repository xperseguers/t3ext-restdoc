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

namespace Causal\Restdoc\Tests\Unit\Resource;

use Causal\Restdoc\Resource\DocumentRootResolver;
use Causal\Restdoc\Resource\InvalidDocumentRootException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\LinkHandling\LinkService;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class DocumentRootResolverTest extends UnitTestCase
{
    private string $publicPath;

    protected function setUp(): void
    {
        parent::setUp();
        // "Public path" of the tests: the fixtures directory contains "lionsbase/en/" and "lionsbase/fr/"
        $this->publicPath = dirname(__DIR__, 2) . '/Fixtures/';
    }

    private function createResolver(?LinkService $linkService = null, ?StorageRepository $storageRepository = null): DocumentRootResolver
    {
        return new DocumentRootResolver(
            $linkService ?? self::createStub(LinkService::class),
            $storageRepository ?? self::createStub(StorageRepository::class),
            $this->publicPath
        );
    }

    #[Test]
    #[DataProvider('plainPaths')]
    public function plainRelativePathIsResolved(string $path): void
    {
        $root = $this->createResolver()->resolve($path);

        self::assertSame(realpath($this->publicPath) . '/lionsbase/en/', $root->absolutePath);
        self::assertSame('lionsbase/en/', $root->relativePath);
        self::assertSame(realpath($this->publicPath) . '/', $root->publicPath);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function plainPaths(): array
    {
        return [
            'with trailing slash' => ['lionsbase/en/'],
            'without trailing slash' => ['lionsbase/en'],
            'with whitespace' => [' lionsbase/en/ '],
        ];
    }

    #[Test]
    #[DataProvider('invalidPaths')]
    public function invalidPathsAreRejected(string $path): void
    {
        $this->expectException(InvalidDocumentRootException::class);
        $this->createResolver()->resolve($path);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidPaths(): array
    {
        return [
            'empty' => [''],
            'missing directory' => ['lionsbase/xx/'],
            'a file, not a directory' => ['lionsbase/README.md'],
            'parent directory' => ['../Fixtures/lionsbase/en/'],
            'hidden parent directory' => ['lionsbase/en/../../../Unit'],
            'absolute path' => ['/etc/'],
            'backslash' => ['lionsbase\\en'],
        ];
    }

    #[Test]
    public function legacyFalNotationIsResolved(): void
    {
        $storage = self::createStub(ResourceStorage::class);
        $storage->method('getDriverType')->willReturn('Local');
        $storage->method('getConfiguration')->willReturn(['basePath' => 'lionsbase/', 'pathType' => 'relative']);
        $repository = self::createStub(StorageRepository::class);
        $repository->method('findByUid')->with(1)->willReturn($storage);

        $root = $this->createResolver(null, $repository)->resolve('file:1:/fr/');

        self::assertSame('lionsbase/fr/', $root->relativePath);
    }

    #[Test]
    public function folderLinkIsResolved(): void
    {
        $storage = self::createStub(ResourceStorage::class);
        $storage->method('getDriverType')->willReturn('Local');
        $storage->method('getConfiguration')->willReturn(['basePath' => 'lionsbase', 'pathType' => 'relative']);
        $folder = self::createStub(Folder::class);
        $folder->method('getStorage')->willReturn($storage);
        $folder->method('getIdentifier')->willReturn('/en/');
        $linkService = self::createStub(LinkService::class);
        $linkService->method('resolveByStringRepresentation')->willReturn(['type' => 'folder', 'folder' => $folder]);

        $root = $this->createResolver($linkService)->resolve('t3://folder?storage=1&identifier=/en/');

        self::assertSame('lionsbase/en/', $root->relativePath);
    }

    #[Test]
    public function nonLocalStorageIsRejected(): void
    {
        $storage = self::createStub(ResourceStorage::class);
        $storage->method('getDriverType')->willReturn('AmazonS3');
        $repository = self::createStub(StorageRepository::class);
        $repository->method('findByUid')->willReturn($storage);

        $this->expectException(InvalidDocumentRootException::class);
        $this->createResolver(null, $repository)->resolve('file:2:/fr/');
    }
}
