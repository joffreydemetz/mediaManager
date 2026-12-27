<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\MediaManager\Tree;

use Symfony\Component\Filesystem\Path;

/**
 * The base of the Redactor-era picker trees (ImageTree, DocumentTree).
 *
 * @deprecated since 3.1.0, removed in 4.0.0: no consumer left; use MediaManager::getTree() / getSelectorList()
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class Tree
{
    protected string $basePath;
    protected string $baseUrl;
    protected string $filter;
    protected array $tree;
    protected array $ignoreFolders = [];
    protected array $ignoreFiles = [];

    /**
     * The library root the tree walks.
     *
     * @return $this
     */
    public function setBasePath(string $basePath)
    {
        $this->basePath = $this->normalizePath($basePath);
        return $this;
    }

    /**
     * The URL prefix of the files.
     *
     * @return $this
     */
    public function setBaseUrl(string $baseUrl)
    {
        $this->baseUrl = $baseUrl;
        return $this;
    }

    /**
     * image or document.
     *
     * @return $this
     */
    public function setFilter(string $filter)
    {
        $this->filter = $filter;
        return $this;
    }

    /**
     * Folder names left out.
     *
     * @return $this
     */
    public function setIgnoreFolders(array $ignoreFolders)
    {
        $this->ignoreFolders = $ignoreFolders;
        return $this;
    }

    /**
     * File names left out.
     *
     * @return $this
     */
    public function setIgnoreFiles(array $ignoreFiles)
    {
        $this->ignoreFiles = $ignoreFiles;
        return $this;
    }

    /** Forward slashes, `.` and `..` resolved (Path::normalize()). */
    protected function normalizePath(string $path): string
    {
        return Path::normalize($path);
    }

    /** Whether an extension belongs to the filter (image or document). */
    protected function checkFileType($ext): bool
    {
        switch ($ext) {
            case 'png':
            case 'jpg':
            case 'jpeg':
            case 'gif':
            case 'bmp':
                $type = 'image';
                break;

            default:
                $type = 'document';
                break;
        }

        return $this->filter === $type;
    }

    /** The tree from the base path. */
    abstract public function getTree(): array;

    /**
     * Fill a tree level from a folder.
     *
     * @param array<mixed>  $tree
     * @return bool
     */
    abstract protected function tree(array &$tree, string $path);
}
