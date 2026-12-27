<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\MediaManager\Tree;

use Symfony\Component\Finder\Finder;

/**
 * Document Tree: a flat list of the documents of the library, for the link picker of an editor.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class DocumentTree extends Tree
{
    protected string $filter = 'document';

    /** @return array<array{id: string, title: string, text: string, icon: string, url: string, ext: string}> */
    public function getTree(): array
    {
        $tree = [];

        $this->tree($tree, $this->basePath);

        return $tree;
    }

    /**
     * @param array<mixed>  $tree  The list, filled in place.
     * @return bool  Whether the list holds an entry.
     */
    protected function tree(array &$tree, string $path): bool
    {
        $path = $this->normalizePath($path);

        $f = str_replace('\\', '/', $path);
        $f = str_replace($this->basePath, '', $f);
        $f = rtrim($f, '/');

        $_folders = [];
        foreach (Finder::create()->directories()->depth(0)->filter(fn(\SplFileInfo $entry) => $entry->getFilename()[0] !== '_')->in($path) as $entry) {
            $_folders[] = $entry->getFilename();
        }
        if ($_folders) {
            foreach ($_folders as $_folder) {
                if (in_array($_folder, $this->ignoreFolders, true)) {
                    continue;
                }

                $this->tree($tree, $path . $_folder . '/');
            }
        }

        $_files = [];
        foreach (Finder::create()->files()->depth(0)->filter(fn(\SplFileInfo $entry) => $entry->getFilename()[0] !== '_')->in($path) as $entry) {
            $_files[] = $entry->getFilename();
        }
        if ($_files) {
            foreach ($_files as $_file) {
                $fi = new \SplFileInfo($_file);
                $ext = $fi->getExtension();

                if (!$this->checkFileType($ext)) {
                    continue;
                }

                if (in_array($_file, $this->ignoreFiles, true)) {
                    continue;
                }

                $icon = match (strtolower($ext)) {
                    'doc', 'docx', 'odt' => 'doc',
                    'xls', 'xlsx', 'ods' => 'xls',
                    'ppt', 'pptx', 'odp' => 'ppt',
                    'pdf' => 'pdf',
                    default => '',
                };

                $tree[] = [
                    'id'    => $_file,
                    'title' => $fi->getBasename('.' . $ext),
                    'text' => ($f ? $f . ' / ' : '') . $fi->getBasename('.' . $ext) . ' (' . $ext . ')',
                    'icon'  => $icon,
                    'url' => $this->baseUrl . ($f ? $f . '/' : '') . $_file,
                    'ext'   => $ext,
                ];
            }
        }

        // the list is flat: whether it holds an entry
        return [] !== $tree;
    }
}
