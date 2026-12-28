<?php

namespace birchseek\craft\articles;

use birchseek\craft\webhook\InvalidPayloadException;

/**
 * The parts of an article.published body that Craft has a place for
 */
final class Article
{
    /**
     * @param string[] $tags
     * @param array<string, string> $imageHashes SHA-256 by image URL
     */
    private function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $slug,
        public readonly string $html,
        public readonly string $markdown,
        public readonly string $summary,
        public readonly string $seoTitle,
        public readonly string $description,
        public readonly array $tags,
        public readonly string $locale,
        public readonly ?int $publishedAt,
        public readonly string $imageUrl,
        public readonly string $imageAlt,
        public readonly array $imageHashes,
        public readonly ?string $jsonLd,
    ) {
    }

    /**
     * @throws InvalidPayloadException
     */
    public static function fromPayload(mixed $data): self
    {
        if (!is_array($data)) {
            throw new InvalidPayloadException('The article is missing.');
        }

        $id = strtolower(self::text($data, 'id'));

        if (!preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', $id)) {
            throw new InvalidPayloadException('article.id is not a UUID.');
        }

        foreach (['title', 'slug', 'html', 'markdown'] as $field) {
            if (self::text($data, $field) === '') {
                throw new InvalidPayloadException("article.$field is missing.");
            }
        }

        $meta = self::list($data, 'meta');
        $featured = self::list($data, 'featured_image');
        $schema = self::list($data, 'schema');
        $description = self::text($meta, 'description');

        return new self(
            id: $id,
            title: self::text($data, 'title'),
            slug: self::text($data, 'slug'),
            html: OpeningHeading::removeFromHtml(self::text($data, 'html'), self::text($data, 'title')),
            markdown: OpeningHeading::removeFromMarkdown(self::text($data, 'markdown'), self::text($data, 'title')),
            summary: self::text($data, 'excerpt') ?: $description,
            seoTitle: self::text($meta, 'title'),
            description: $description,
            tags: array_values(array_filter(self::list($data, 'tags'), fn($tag) => is_string($tag) && trim($tag) !== '')),
            locale: self::text($data, 'locale'),
            publishedAt: strtotime(self::text($data, 'published_at')) ?: null,
            imageUrl: self::text($featured, 'url'),
            imageAlt: self::text($featured, 'alt'),
            imageHashes: self::hashes([$featured, ...self::list($data, 'images')]),
            jsonLd: $schema ? json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
        );
    }

    private static function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    private static function list(array $data, string $key): array
    {
        return is_array($data[$key] ?? null) ? $data[$key] : [];
    }

    private static function hashes(array $images): array
    {
        $hashes = [];

        foreach (array_filter($images, 'is_array') as $image) {
            if (preg_match('/^[0-9a-f]{64}$/', self::text($image, 'sha256'))) {
                $hashes[self::text($image, 'url')] = $image['sha256'];
            }
        }

        return $hashes;
    }
}
