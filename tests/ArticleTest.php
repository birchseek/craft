<?php

namespace birchseek\crafttests;

use birchseek\craft\articles\Article;
use birchseek\craft\articles\SeomaticValue;
use birchseek\craft\images\Image;
use birchseek\craft\webhook\InvalidPayloadException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArticleTest extends TestCase
{
    private const ARTICLE = [
        'id' => '0197F9C8-1a2b-7d4e-8f3c-5b6a7c8d9e0f',
        'title' => 'A title',
        'slug' => 'a-title',
        'html' => '<p>Text.</p>',
        'markdown' => 'Text.',
    ];

    public function testReadsAllFields(): void
    {
        $hash = str_repeat('a', 64);
        $article = Article::fromPayload(self::ARTICLE + [
            'tags' => ['one', ' ', 3, 'two'],
            'published_at' => '2026-12-27T09:30:00.000Z',
            'meta' => ['title' => 'SEO title', 'description' => 'Description'],
            'featured_image' => ['url' => 'https://api.birchseek.com/m/a.webp', 'alt' => 'Alt', 'sha256' => $hash],
            'images' => [['url' => 'https://api.birchseek.com/m/b.webp', 'sha256' => '../../x'], 'no image'],
            'schema' => ['@context' => 'https://schema.org', '@graph' => []],
        ]);

        self::assertSame('0197f9c8-1a2b-7d4e-8f3c-5b6a7c8d9e0f', $article->id);
        self::assertSame(['one', 'two'], $article->tags);
        self::assertSame('Description', $article->summary);
        self::assertSame(gmmktime(9, 30, 0, 12, 27, 2026), $article->publishedAt);
        self::assertSame(['https://api.birchseek.com/m/a.webp' => $hash], $article->imageHashes);
        self::assertSame('{"@context":"https://schema.org","@graph":[]}', $article->jsonLd);
    }

    public function testOptionalFieldsCanBeMissing(): void
    {
        $article = Article::fromPayload(self::ARTICLE + ['featured_image' => null, 'published_at' => null]);

        self::assertSame('', $article->imageUrl);
        self::assertSame([], $article->tags);
        self::assertNull($article->publishedAt);
        self::assertNull($article->jsonLd);
    }

    public static function headings(): iterable
    {
        yield 'the title' => ["Tom & Jerry's", 'html', "<h1>Tom &amp; jerry's</h1>\n<p>Text</p>", '<p>Text</p>'];
        yield 'another h1' => ['Title', 'html', '<h1>Other</h1><p>Text</p>', '<h1>Other</h1><p>Text</p>'];
        yield 'a later h1' => ['Title', 'html', '<p>Text</p><h1>Title</h1>', '<p>Text</p><h1>Title</h1>'];
        yield 'the title in Markdown' => ['Learn C#', 'markdown', "# learn C# ##\n\nText", 'Text'];
        yield 'an entity in Markdown' => ['Use <b> & co', 'markdown', "# Use &lt;b> & co\n\nText", 'Text'];
        yield 'another h1 in Markdown' => ['Title', 'markdown', "# Other\n\nText", "# Other\n\nText"];
        yield 'an h2 in Markdown' => ['Title', 'markdown', "## Title\n\nText", "## Title\n\nText"];
    }

    #[DataProvider('headings')]
    public function testTakesOutAnOpeningH1ThatRepeatsTheTitle(string $title, string $field, string $body, string $expected): void
    {
        $article = Article::fromPayload(['title' => $title, $field => $body] + self::ARTICLE);

        self::assertSame($expected, $article->$field);
    }

    public static function invalidArticles(): iterable
    {
        yield 'no article' => [null];
        yield 'text' => ['article'];
        yield 'an ID that is not a UUID' => [['id' => '42'] + self::ARTICLE];
        yield 'no title' => [['title' => ' '] + self::ARTICLE];
        yield 'a slug that is not text' => [['slug' => ['a']] + self::ARTICLE];
        yield 'no Markdown' => [['markdown' => null] + self::ARTICLE];
    }

    #[DataProvider('invalidArticles')]
    public function testRefusesAnInvalidArticle(mixed $data): void
    {
        $this->expectException(InvalidPayloadException::class);

        Article::fromPayload($data);
    }

    public function testSeomaticKeepsItsOtherSettings(): void
    {
        $article = Article::fromPayload(self::ARTICLE + ['meta' => ['title' => 'New', 'description' => 'Description']]);
        $value = SeomaticValue::from($article, new Image(7, null, 1, 1), [
            'metaGlobalVars' => ['seoTitle' => 'Old', 'robots' => 'none'],
            'metaBundleSettings' => ['seoTitleSource' => 'fromField'],
            'metaSiteVars' => ['siteName' => 'Site'],
        ]);

        self::assertSame(['seoTitle' => 'New', 'seoDescription' => 'Description', 'robots' => 'none'], $value['metaGlobalVars']);
        self::assertSame('fromCustom', $value['metaBundleSettings']['seoTitleSource']);
        self::assertSame([7], $value['metaBundleSettings']['seoImageIds']);
        self::assertSame(['siteName' => 'Site'], $value['metaSiteVars']);
    }
}
