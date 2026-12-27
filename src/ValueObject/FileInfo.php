<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\MediaManager\ValueObject;

/**
 * Raw facts about one file.
 *
 * Deliberately unformatted : date display, size rounding and download URLs
 * belong to the consumer.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class FileInfo
{
    /** Sizes in bytes, dates as Unix timestamps, dimensions for images only. */
    public function __construct(
        public string $name,
        public string $namenoext,
        public string $ext,
        public string $folder,
        public string $mime,
        public int $sizeBytes,
        public ?int $createdAt = null,
        public ?int $modifiedAt = null,
        public bool $isImage = false,
        public ?int $width = null,
        public ?int $height = null,
    ) {}

    /**
     * Library-relative path of the file.
     */
    public function value(): string
    {
        return ('' === $this->folder ? '' : $this->folder . '/') . $this->name;
    }

    /** @return array<string, mixed>  the properties as an array */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'namenoext' => $this->namenoext,
            'ext' => $this->ext,
            'path' => $this->folder,
            'mime' => $this->mime,
            'sizeBytes' => $this->sizeBytes,
            'createdAt' => $this->createdAt,
            'modifiedAt' => $this->modifiedAt,
            'isImage' => $this->isImage,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
