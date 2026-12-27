<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\MediaManager\ValueObject;

use Symfony\Component\Filesystem\Path;

/**
 * Media library configuration.
 *
 * Everything the manager needs to know about the library it drives : where it
 * lives, which folders are off limits, what may be uploaded and how big.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class MediaConfig
{
    /**
     * Paths as given: fromArray() canonicalises them, this constructor does not.
     *
     * @param string[]  $systemFolders  folders that may not be renamed, moved or deleted
     * @param string[]  $extsImage
     * @param string[]  $extsDocument
     * @param string[]  $mimesImage
     * @param string[]  $mimesDocument
     * @param int       $maxWeightFiles  library quota in Mo, 0 = none
     * @param int       $maxNumFiles     library quota in files, 0 = none
     */
    public function __construct(
        public string $rootPath,
        public array $systemFolders = [],
        public array $extsImage = [],
        public array $extsDocument = [],
        public array $mimesImage = [],
        public array $mimesDocument = [],
        public int $maxWeightImage = 2,
        public int $maxWeightDocument = 5,
        public int $maxWeightFiles = 0,
        public int $maxNumFiles = 0,
        public int $maxPictureLongSide = 1800,
        public string $protectPath = '',
        public string $watermarkPath = '',
    ) {}

    /**
     * Build from a configuration bag.
     *
     * Accepts the key names as they appear in a Callisto `components.medias.*`
     * config block, so a consumer can hand its raw config over untouched.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            rootPath: self::cleanPath((string) ($data['rootPath'] ?? '')),
            systemFolders: \array_values((array) ($data['systemFolders'] ?? [])),
            extsImage: (array) ($data['extsImage'] ?? []),
            extsDocument: (array) ($data['extsDocument'] ?? []),
            mimesImage: (array) ($data['mimesImage'] ?? []),
            mimesDocument: (array) ($data['mimesDocument'] ?? []),
            maxWeightImage: (int) ($data['maxWeightImage'] ?? 2),
            maxWeightDocument: (int) ($data['maxWeightDocument'] ?? 5),
            maxWeightFiles: (int) ($data['maxWeightFiles'] ?? 0),
            maxNumFiles: (int) ($data['maxNumFiles'] ?? 0),
            maxPictureLongSide: (int) ($data['maxPictureLongSide'] ?? 1800),
            protectPath: self::cleanPath((string) ($data['protectPath'] ?? '')),
            watermarkPath: self::cleanPath((string) ($data['watermarkPath'] ?? '')),
        );
    }

    /**
     * Every authorized mime type, documents first.
     *
     * @return string[]
     */
    public function authMimes(): array
    {
        return \array_merge($this->mimesDocument, $this->mimesImage);
    }

    /**
     * Every authorized extension, documents first.
     *
     * @return string[]
     */
    public function authExts(): array
    {
        return \array_merge($this->extsDocument, $this->extsImage);
    }

    /**
     * The effective upload ceiling, in Mo.
     */
    public function maxWeight(): int
    {
        return \max(1, $this->maxWeightDocument, $this->maxWeightImage);
    }

    /**
     * Dropzone `acceptedFiles` list : mimes then dotted extensions.
     *
     * @return string[]
     */
    public function acceptedFiles(): array
    {
        return self::accepted($this->authMimes(), $this->authExts());
    }

    /**
     * Dropzone `acceptedFiles` for images: mimes then dotted extensions.
     *
     * @return string[]
     */
    public function imageAcceptedFiles(): array
    {
        return self::accepted($this->mimesImage, $this->extsImage);
    }

    /**
     * Dropzone `acceptedFiles` for documents: mimes then dotted extensions.
     *
     * @return string[]
     */
    public function documentAcceptedFiles(): array
    {
        return self::accepted($this->mimesDocument, $this->extsDocument);
    }

    /**
     * Case does not count : the disk may not care, and the request spells the
     * folder however the browser last saw it.
     */
    public function isSystemFolder(string $folder): bool
    {
        $folder = \mb_strtolower(\trim(\str_replace('\\', '/', $folder), '/'));

        foreach ($this->systemFolders as $systemFolder) {
            if ($folder === \mb_strtolower(\trim(\str_replace('\\', '/', (string) $systemFolder), '/'))) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed>  the properties as an array */
    public function toArray(): array
    {
        return [
            'rootPath' => $this->rootPath,
            'systemFolders' => $this->systemFolders,
            'extsImage' => $this->extsImage,
            'extsDocument' => $this->extsDocument,
            'mimesImage' => $this->mimesImage,
            'mimesDocument' => $this->mimesDocument,
            'maxWeightImage' => $this->maxWeightImage,
            'maxWeightDocument' => $this->maxWeightDocument,
            'maxWeightFiles' => $this->maxWeightFiles,
            'maxNumFiles' => $this->maxNumFiles,
            'maxPictureLongSide' => $this->maxPictureLongSide,
            'protectPath' => $this->protectPath,
            'watermarkPath' => $this->watermarkPath,
        ];
    }

    /**
     * @param string[] $mimes
     * @param string[] $exts
     * @return string[]
     */
    private static function accepted(array $mimes, array $exts): array
    {
        $accepted = [];

        foreach ($mimes as $mime) {
            $accepted[] = $mime;
        }

        foreach ($exts as $ext) {
            $accepted[] = '.' . $ext;
        }

        return $accepted;
    }

    private static function cleanPath(string $path): string
    {
        if ('' === $path) {
            return '';
        }

        return \rtrim(Path::canonicalize($path), '/');
    }
}
