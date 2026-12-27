<?php

namespace birchseek\craft\images;

/**
 * An image in a volume
 */
final class Image
{
    /**
     * @param string|null $url Null when the file system has no public URLs
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $url,
        public readonly ?int $width,
        public readonly ?int $height,
    ) {
    }
}
