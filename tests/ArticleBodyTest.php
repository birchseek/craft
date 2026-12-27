<?php

namespace birchseek\crafttests;

use birchseek\craft\articles\ArticleBody;
use birchseek\craft\images\Image;
use birchseek\craft\images\ImageLibrary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArticleBodyTest extends TestCase
{
    public function testUsesTheCopyOfAnImage(): void
    {
        $html = '<p><img src="https://api.birchseek.com/m/a.webp?x=1&amp;y=2" alt="A &quot;b&quot; &lt;c&gt;" /></p>';
        $asked = [];
        $copy = static function(string $url, string $alt) use (&$asked) {
            $asked[] = [$url, $alt];

            return new Image(7, 'https://example.com/a.webp', 800, 450);
        };

        self::assertSame(
            '<p><img src="https://example.com/a.webp#asset:7" width="800" height="450" alt="A &quot;b&quot; &lt;c&gt;"></p>',
            ArticleBody::html($html, $copy, true),
        );
        self::assertStringContainsString('src="https://example.com/a.webp"', ArticleBody::html($html, $copy, false));
        self::assertSame(array_fill(0, 2, ['https://api.birchseek.com/m/a.webp?x=1&y=2', 'A "b" <c>']), $asked);
    }

    public function testKeepsTheUrlWhenThereIsNoCopy(): void
    {
        self::assertStringContainsString('src="https://example.com/a.png"', self::html('<p><img src="https://example.com/a.png" alt="A" /></p>'));
    }

    public function testKeepsTheYouTubeVideoOnly(): void
    {
        $html = self::html(
            '<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" title="A &amp; B" onload="x()" allowfullscreen></iframe>'
            . '<iframe src="https://example.com/embed/dQw4w9WgXcQ"></iframe>'
            . '<iframe src="https://www.youtube-nocookie.com.example.com/embed/dQw4w9WgXcQ"></iframe>',
        );

        self::assertSame(1, substr_count($html, 'youtube-nocookie.com/embed/dQw4w9WgXcQ"'));
        self::assertStringNotContainsString('example.com', $html);
        self::assertStringNotContainsString('onload', $html);
    }

    public function testTakesOutScripts(): void
    {
        $html = self::html('<p onclick="x()">Text<script>alert(1)</script> <a href="javascript:x()">link</a></p>');

        self::assertSame('<p>Text <a>link</a></p>', $html);
    }

    public function testKeepsCodeSamplesAndTables(): void
    {
        $html = '<pre><code class="language-html">&lt;script src="a.js"&gt;&lt;/script&gt; $a &amp;&amp; $b</code></pre>'
            . '<table><thead><tr><th>A</th></tr></thead><tbody><tr><td>1</td></tr></tbody></table>';

        self::assertSame($html, self::html($html));
    }

    public function testMarkdownImages(): void
    {
        $copy = static fn(string $url, string $alt) => $url === 'https://api.birchseek.com/m/a.webp' && $alt === 'A ] b' ? new Image(7, 'https://example.com/a.webp', 1, 1) : null;

        self::assertSame(
            "![A \\] b](https://example.com/a.webp)\n\n![B](https://example.org/b.png) [link](https://api.birchseek.com/m/a.webp)",
            ArticleBody::markdown("![A \\] b](https://api.birchseek.com/m/a.webp)\n\n![B](https://example.org/b.png) [link](https://api.birchseek.com/m/a.webp)", $copy),
        );
    }

    public static function urls(): iterable
    {
        yield ['https://api.birchseek.com/m/a.webp', true];
        yield ['http://api.birchseek.com/m/a.webp', false];
        yield ['https://api.birchseek.com:8443/m/a.webp', false];
        yield ['https://user@api.birchseek.com/m/a.webp', false];
        yield ['https://api.birchseek.com.example.com/m/a.webp', false];
        yield ['//api.birchseek.com/m/a.webp', false];
        yield ['', false];
    }

    #[DataProvider('urls')]
    public function testOnlyBirchSeekImagesAreCopied(string $url, bool $expected): void
    {
        self::assertSame($expected, ImageLibrary::isAllowed($url));
    }

    private static function html(string $html): string
    {
        return ArticleBody::html($html, static fn() => null, true);
    }
}
