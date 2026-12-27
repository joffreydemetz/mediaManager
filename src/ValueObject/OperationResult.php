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
 * Outcome of a media operation.
 *
 * Carries a translation KEY and its params, never a rendered message : the
 * package has no language layer, the consumer translates.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class OperationResult
{
    /**
     * @param array<string, mixed> $params
     * @param array<string, mixed> $data
     */
    private function __construct(
        public bool $success,
        public string $key = '',
        public array $params = [],
        public array $data = [],
    ) {}

    /**
     * A success: a translation key, its params, and the payload (folder, file, parent...).
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $data
     */
    public static function ok(string $key = '', array $params = [], array $data = []): self
    {
        return new self(true, $key, $params, $data);
    }

    /**
     * A failure: a MEDIAMANAGER_ERROR_* translation key and its params.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $data
     */
    public static function fail(string $key, array $params = [], array $data = []): self
    {
        return new self(false, $key, $params, $data);
    }

    /** Whether the operation succeeded. */
    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * A value from the operation payload (new folder path, parent, file name, ..).
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    /** @return array<string, mixed>  the result as an array */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'key' => $this->key,
            'params' => $this->params,
            'data' => $this->data,
        ];
    }
}
