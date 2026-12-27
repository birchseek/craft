<?php

namespace birchseek\craft\articles;

use birchseek\craft\images\Image;
use craft\helpers\Html;
use craft\helpers\HtmlPurifier;

/**
 * Makes the text of an article safe and points its images at the local copies
 */
final class ArticleBody
{
    /**
     * The classes stay for the language of a code sample. The frames are the YouTube embeds only.
     */
    private const PURIFIER_CONFIG = [
        'HTML.SafeIframe' => true,
        'URI.SafeIframeRegexp' => '%^https://www\.youtube-nocookie\.com/embed/[\w-]+$%',
        'HTML.TargetNoreferrer' => false,
        'HTML.TargetNoopener' => false,
    ];

    /**
     * The HTML for a field.
     *
     * @param callable(string, string): ?Image $copyImage Gives the copy for an image URL and alt text, or null to keep the URL
     * @param bool $withReferences Whether the field turns "url#asset:id" into a reference tag, as CKEditor and Redactor do
     */
    public static function html(string $html, callable $copyImage, bool $withReferences): string
    {
        $html = HtmlPurifier::process($html, self::PURIFIER_CONFIG);

        $html = preg_replace_callback('~<iframe\b[^>]*></iframe>~', fn(array $match) => self::video($match[0]), $html);

        return trim(preg_replace_callback(
            '~<img\b[^>]*>~',
            fn(array $match) => self::image($match[0], $copyImage, $withReferences),
            $html,
        ));
    }

    /**
     * The Markdown for a field, with the URLs of the copies.
     *
     * @param callable(string, string): ?Image $copyImage
     */
    public static function markdown(string $markdown, callable $copyImage): string
    {
        return preg_replace_callback(
            '~!\[((?:\\\\.|[^\]\\\\])*)\]\(([^)\s]+)~',
            fn(array $match) => "![$match[1]](" . ($copyImage($match[2], stripslashes($match[1]))->url ?? $match[2]),
            $markdown,
        );
    }

    private static function video(string $tag): string
    {
        return Html::tag('iframe', '', [
            'src' => self::attribute($tag, 'src'),
            'title' => self::attribute($tag, 'title') ?: 'YouTube',
            'width' => 560,
            'height' => 315,
            'allowfullscreen' => true,
        ]);
    }

    private static function image(string $tag, callable $copyImage, bool $withReferences): string
    {
        $alt = self::attribute($tag, 'alt');
        $copy = $copyImage(self::attribute($tag, 'src'), $alt);

        if (!$copy instanceof Image || $copy->url === null) {
            return $tag;
        }

        return Html::tag('img', '', [
            'src' => $copy->url . ($withReferences ? "#asset:$copy->id" : ''),
            'alt' => $alt,
            'width' => $copy->width,
            'height' => $copy->height,
        ]);
    }

    private static function attribute(string $tag, string $name): string
    {
        return preg_match('~\s' . $name . '="([^"]*)"~', $tag, $match) ? Html::decode($match[1]) : '';
    }
}
