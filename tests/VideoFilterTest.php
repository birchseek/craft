<?php

namespace birchseek\crafttests;

use birchseek\craft\articles\VideoFilter;
use PHPUnit\Framework\TestCase;

final class VideoFilterTest extends TestCase
{
    private const VIDEO = 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ';

    public function testAddsTheAddressToAPattern(): void
    {
        foreach (['%^(https?:)?//(www\.youtube\.com/|player\.vimeo\.com/)%', '/^https:\/\/player\.vimeo\.com\//i'] as $pattern) {
            $extended = VideoFilter::extend($pattern);

            self::assertSame(1, preg_match($extended, self::VIDEO));
            self::assertSame(1, preg_match($extended, 'https://player.vimeo.com/video/1'));
            self::assertSame(0, preg_match($extended, 'https://example.com/?' . self::VIDEO));
        }
    }

    public function testOtherPatterns(): void
    {
        self::assertSame(1, preg_match(VideoFilter::extend(''), self::VIDEO));
        self::assertSame('%//www\.youtube-nocookie\.com/%', VideoFilter::extend('%//www\.youtube-nocookie\.com/%'));
        self::assertSame('{^https://example\.com/}', VideoFilter::extend('{^https://example\.com/}'));
    }
}
