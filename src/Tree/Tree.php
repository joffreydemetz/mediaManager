<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\MediaManager\Tree;

use Symfony\Component\Filesystem\Path;

/**
 * The base of the editor's picker trees (ImageTree, DocumentTree).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class Tree
{
    protected string $basePath;
    protected string $baseUrl;
    protected string $filter;

    /** @var array<string> */
    protected array $ignoreFolders = [];

    /** @var array<string> */
    protected array $ignoreFiles = [];

    /**
     * The library root the tree walks.
     */
    public function setBasePath(string $basePath): static
    {
        $this->basePath = $this->normalizePath($basePath);
        return $this;
    }

    /**
     * The URL prefix of the files.
     */
    public function setBaseUrl(string $baseUrl): static
    {
        $this->baseUrl = $baseUrl;
        return $this;
    }

    /**
     * image or document.
     */
    public function setFilter(string $filter): static
    {
        $this->filter = $filter;
        return $this;
    }

    /**
     * Folder names left out.
     *
     * @param array<string> $ignoreFolders
     */
    public function setIgnoreFolders(array $ignoreFolders): static
    {
        $this->ignoreFolders = $ignoreFolders;
        return $this;
    }

    /**
     * File names left out.
     *
     * @param array<string> $ignoreFiles
     */
    public function setIgnoreFiles(array $ignoreFiles): static
    {
        $this->ignoreFiles = $ignoreFiles;
        return $this;
    }

    /** Forward slashes, `.` and `..` resolved (Path::normalize()). */
    protected function normalizePath(string $path): string
    {
        return Path::normalize($path);
    }

    /** Whether an extension, in any case, belongs to the filter: image, or document for anything else. */
    protected function checkFileType(string $ext): bool
    {
        $type = match (strtolower($ext)) {
            'png', 'jpg', 'jpeg', 'gif', 'bmp' => 'image',
            default => 'document',
        };

        return $this->filter === $type;
    }

    /**
     * The tree from the base path.
     *
     * @return array<mixed>
     */
    abstract public function getTree(): array;

    /**
     * Fill a tree level from a folder.
     *
     * @param array<mixed>  $tree
     * @return bool  Whether it holds something.
     */
    abstract protected function tree(array &$tree, string $path): bool;
}
