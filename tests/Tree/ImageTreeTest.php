<?php

declare(strict_types=1);

namespace JDZ\MediaManager\Tests\Tree;

use JDZ\MediaManager\Tree\DocumentTree;
use JDZ\MediaManager\Tree\ImageTree;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class ImageTreeTest extends TestCase
{
    use TreeFixture;

    public function testRootFilesAreListedWithBaseUrl(): void
    {
        $tree = (new ImageTree())
          ->setBasePath($this->fixturePath())
          ->setBaseUrl('../media/')
          ->getTree();

        $urls = array_column($tree['files'], 'url', 'id');

        $this->assertSame('../media/root.gif', $urls['root.gif']);
        $this->assertArrayNotHasKey('manual.pdf', $urls, 'documents must be filtered out');
        $this->assertArrayNotHasKey('_draft.jpg', $urls, 'underscore files must be skipped');
    }

    public function testFolderRecursionBuildsRelativeUrls(): void
    {
        $tree = (new ImageTree())
          ->setBasePath($this->fixturePath())
          ->setBaseUrl('../media/')
          ->getTree();

        $folders = array_column($tree['folders'], null, 'label');

        $this->assertArrayHasKey('photos', $folders);
        $urls = array_column($folders['photos']['files'], 'url', 'id');
        $this->assertSame('../media/photos/a.jpg', $urls['a.jpg']);
        $this->assertSame('../media/photos/b.png', $urls['b.png']);
        $this->assertArrayNotHasKey('notes.pdf', $urls);
    }

    public function testFoldersWithoutImagesAreDropped(): void
    {
        $tree = (new ImageTree())
          ->setBasePath($this->fixturePath())
          ->setBaseUrl('../media/')
          ->getTree();

        $labels = array_column($tree['folders'], 'label');

        $this->assertNotContains('docs', $labels, 'document-only folder must be dropped');
        $this->assertNotContains('empty', $labels, 'empty folder must be dropped');
        $this->assertNotContains('_private', $labels, 'underscore folder must be skipped');
    }

    public function testIgnoreListsAreHonored(): void
    {
        $tree = (new ImageTree())
          ->setBasePath($this->fixturePath())
          ->setBaseUrl('../media/')
          ->setIgnoreFolders(['photos'])
          ->setIgnoreFiles(['root.gif'])
          ->getTree();

        $this->assertNotContains('photos', array_column($tree['folders'] ?? [], 'label'));
        $this->assertNotContains('root.gif', array_column($tree['files'] ?? [], 'id'));
    }

    public function testFilterDecidesWhichFilesAreKept(): void
    {
        $tree = (new ImageTree())
          ->setBasePath($this->fixturePath())
          ->setBaseUrl('../media/')
          ->setFilter('document')
          ->getTree();

        $this->assertSame(['manual.pdf'], array_column($tree['files'], 'id'));
        $this->assertEqualsCanonicalizing(['docs', 'photos'], array_column($tree['folders'], 'label'));
    }

    /** 4.0.0: the path is the folder's in the library (it was the one on the server, sent to the browser) */
    public function testTheFolderPathIsFromTheLibraryRoot(): void
    {
        (new Filesystem())->dumpFile($this->fixturePath() . 'photos/2024/c.jpg', 'c');

        $tree = (new ImageTree())->setBasePath($this->fixturePath())->setBaseUrl('../media/')->getTree();
        $photos = array_column($tree['folders'], null, 'label')['photos'];

        $this->assertSame(['photos/', 'photos/2024/'], [$photos['path'], $photos['folders'][0]['path']]);
        $this->assertStringNotContainsString(basename($this->fixtureDir), (string) json_encode($tree));
    }

    /** 4.0.0: PHOTO.JPG is an image (it was listed with the documents) */
    public function testTheCaseOfAnExtensionDoesNotCount(): void
    {
        (new Filesystem())->dumpFile($this->fixturePath() . 'photos/PHOTO.JPG', 'x');

        $tree = (new ImageTree())->setBasePath($this->fixturePath())->setBaseUrl('../media/')->getTree();
        $photos = array_column($tree['folders'], null, 'label')['photos'];
        $documents = (new DocumentTree())->setBasePath($this->fixturePath())->setBaseUrl('../media/')->getTree();

        $this->assertSame(['PHOTO', 'JPG'], [array_column($photos['files'], null, 'id')['PHOTO.JPG']['title'], array_column($photos['files'], null, 'id')['PHOTO.JPG']['ext']]);
        $this->assertNotContains('PHOTO.JPG', array_column($documents, 'id'));
    }

    public function testFileEntryShape(): void
    {
        $tree = (new ImageTree())
          ->setBasePath($this->fixturePath())
          ->setBaseUrl('../media/')
          ->getTree();

        $files = array_column($tree['files'], null, 'id');

        $this->assertSame(['url', 'id', 'title', 'ext'], array_keys($files['root.gif']));
        $this->assertSame('root', $files['root.gif']['title']);
        $this->assertSame('gif', $files['root.gif']['ext']);
    }
}
