<?php

declare(strict_types=1);

namespace JDZ\MediaManager\Tests\Manager;

use JDZ\MediaManager\Manager\MediaManager;
use JDZ\MediaManager\ValueObject\OperationResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Request values no folder or file name can hold: a NUL byte (PHP 8.6 file
 * functions throw a ValueError on it instead of returning false) and a
 * `://` (symfony/filesystem before 7.4.23 took everything up to it as a
 * root, so `..` in front of it escaped the library).
 */
class HostileInputTest extends TestCase
{
    use ManagerFixture;

    public static function nulByteProvider(): array
    {
        $nul = "a\0b";

        return [
            'getFilesystem' => [static fn(MediaManager $m) => $m->getFilesystem($nul)],
            'getFolderInfos' => [static fn(MediaManager $m) => $m->getFolderInfos($nul)],
            'getFileInfos folder' => [static fn(MediaManager $m) => $m->getFileInfos($nul, 'a.jpg')],
            'getFileInfos file' => [static fn(MediaManager $m) => $m->getFileInfos('photos', $nul)],
            'getImageMetadata' => [static fn(MediaManager $m) => $m->getImageMetadata('photos/' . $nul)],
            'getSelectorList' => [static fn(MediaManager $m) => $m->getSelectorList($nul)],
            'createFolder parent' => [static fn(MediaManager $m) => $m->createFolder($nul, 'x')],
            'createFolder name' => [static fn(MediaManager $m) => $m->createFolder('', $nul)],
            'renameFolder folder' => [static fn(MediaManager $m) => $m->renameFolder('photos/' . $nul, 'x')],
            'renameFolder name' => [static fn(MediaManager $m) => $m->renameFolder('photos/sub', $nul)],
            'moveFolder folder' => [static fn(MediaManager $m) => $m->moveFolder('photos/' . $nul, 'empty')],
            'moveFolder target' => [static fn(MediaManager $m) => $m->moveFolder('photos/sub', $nul)],
            'deleteFolder' => [static fn(MediaManager $m) => $m->deleteFolder('photos/' . $nul)],
            'renameFile folder' => [static fn(MediaManager $m) => $m->renameFile($nul, 'a.jpg', 'x')],
            'renameFile file' => [static fn(MediaManager $m) => $m->renameFile('photos', $nul, 'x')],
            'renameFile new name' => [static fn(MediaManager $m) => $m->renameFile('photos', 'a.jpg', $nul)],
            'moveFile folder' => [static fn(MediaManager $m) => $m->moveFile($nul, 'a.jpg', 'empty')],
            'moveFile file' => [static fn(MediaManager $m) => $m->moveFile('photos', $nul, 'empty')],
            'moveFile target' => [static fn(MediaManager $m) => $m->moveFile('photos', 'a.jpg', $nul)],
            'deleteFile folder' => [static fn(MediaManager $m) => $m->deleteFile($nul, 'a.jpg')],
            'deleteFile file' => [static fn(MediaManager $m) => $m->deleteFile('photos', $nul)],
            'resolveDownloadPath' => [static fn(MediaManager $m) => $m->resolveDownloadPath('photos', $nul)],
            'protectImage' => [static fn(MediaManager $m) => $m->protectImage('photos', $nul)],
            'unprotectImage' => [static fn(MediaManager $m) => $m->unprotectImage('photos', $nul)],
            'isProtected' => [static fn(MediaManager $m) => $m->isProtected($nul, 'a.jpg')],
        ];
    }

    #[DataProvider('nulByteProvider')]
    public function testANulByteIsRefusedNotThrown(\Closure $operation): void
    {
        $result = $operation($this->manager());

        if ($result instanceof OperationResult) {
            $this->assertFalse($result->isSuccess());
        } elseif (\is_array($result)) {
            $this->assertIsArray($result);
        } else {
            $this->assertContains($result, [null, false]);
        }

        $this->assertFileExists($this->rootPath('photos/a.jpg'));
        $this->assertDirectoryExists($this->rootPath('photos/sub'));
    }

    /** 3.1.0: refused (SplFileInfo threw a ValueError on every PHP version) */
    public function testAnUploadWithANulInItsClientNameIsRefused(): void
    {
        $file = $this->uploadedPng('ok.png');
        $file = new \Symfony\Component\HttpFoundation\File\UploadedFile($file->getPathname(), "evil\0.png", 'image/png', null, true);

        $result = $this->manager()->upload($file, 'photos');

        $this->assertFalse($result->success);
        $this->assertSame('MEDIAMANAGER_ERROR_INVALID_PATH', $result->key);
    }

    public function testAnUploadIntoANulFolderIsRefused(): void
    {
        $result = $this->manager()->upload($this->uploadedPng('ok.png'), "a\0b");

        $this->assertFalse($result->success);
    }

    public static function schemeProvider(): array
    {
        return [
            'one level up' => ['../a://x'],
            'to /tmp' => ['../../../../../../../../tmp/jdz-mm-escape://x/y'],
            'inside, still refused' => ['photos/a://x'],
            'a bare colon' => ['a:b'],
        ];
    }

    #[DataProvider('schemeProvider')]
    public function testASchemeLikeFolderIsRefused(string $folder): void
    {
        $this->assertNull($this->manager()->paths()->folderPath($folder));
        $this->assertNull($this->manager()->paths()->filePath($folder, 'a.jpg'));
    }

    public function testCreateFolderCannotEscapeThroughAScheme(): void
    {
        $result = $this->manager()->createFolder('', '../escape://x');

        $this->assertFalse($result->isSuccess());
        $this->assertDirectoryDoesNotExist($this->baseDir . '/escape:');
        $this->assertDirectoryDoesNotExist($this->baseDir . '/escape');
    }

    public function testHarmlessTraversalStillResolves(): void
    {
        $this->assertSame($this->rootPath('photos'), $this->manager()->paths()->folderPath('photos/sub/..'));
    }
}
