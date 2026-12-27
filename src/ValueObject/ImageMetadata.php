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
 * Geometry of one image — what a cropper needs before it opens.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class ImageMetadata
{
    public const string LANDSCAPE = 'landscape';
    public const string PORTRAIT = 'portrait';
    public const string SQUARE = 'square';

    /** Prefer forImage() / forOther(). */
    public function __construct(
        public string $path,
        public string $fullPath,
        public string $mime,
        public bool $isImage,
        public ?int $width = null,
        public ?int $height = null,
        public ?float $ratio = null,
        public string $orientation = '',
    ) {}

    /** An image: its dimensions, ratio (one decimal) and orientation. */
    public static function forImage(string $path, string $fullPath, string $mime, int $width, int $height): self
    {
        if ($width > $height) {
            $orientation = self::LANDSCAPE;
        } elseif ($width < $height) {
            $orientation = self::PORTRAIT;
        } else {
            $orientation = self::SQUARE;
        }

        return new self(
            $path,
            $fullPath,
            $mime,
            true,
            $width,
            $height,
            $height > 0 ? \round($width / $height, 1) : null,
            $orientation,
        );
    }

    /** Any other file: path and mime only. */
    public static function forOther(string $path, string $fullPath, string $mime): self
    {
        return new self($path, $fullPath, $mime, false);
    }

    /** @return array<string, mixed>  the properties as an array */
    public function toArray(): array
    {
        $data = [
            'filepath' => $this->path,
            'fullpath' => $this->fullPath,
            'mime' => $this->mime,
        ];

        if (true === $this->isImage) {
            $data['width'] = $this->width;
            $data['height'] = $this->height;
            $data['ratio'] = $this->ratio;
            $data['orientation'] = $this->orientation;
        }

        return $data;
    }
}
