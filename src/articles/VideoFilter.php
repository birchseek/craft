<?php

namespace birchseek\craft\articles;

use HTMLPurifier_Config;

/**
 * Lets CKEditor and Redactor fields keep the YouTube embeds of an article
 *
 * The default filter of a Craft project takes the address out of them, because it is on youtube-nocookie.com.
 */
final class VideoFilter
{
    private const URL = 'https://www.youtube-nocookie.com/embed/';

    /**
     * Does nothing when the project does not allow any frames.
     */
    public static function allowVideos(HTMLPurifier_Config $config): void
    {
        if ($config->get('HTML.SafeIframe')) {
            $config->set('URI.SafeIframeRegexp', self::extend((string)$config->get('URI.SafeIframeRegexp')));
            $config->getHTMLDefinition(true)?->addAttribute('iframe', 'allowfullscreen', 'Bool');
        }
    }

    /**
     * Adds the address to a pattern such as `%^https://player\.vimeo\.com/%`.
     */
    public static function extend(string $pattern): string
    {
        if ($pattern === '') {
            return '%^' . preg_quote(self::URL, '%') . '%';
        }

        $delimiter = $pattern[0];
        $end = strrpos($pattern, $delimiter);

        // The end is also 0 for a pattern in brackets, which has another character there.
        if ($end === 0 || preg_match($pattern, self::URL)) {
            return $pattern;
        }

        return $delimiter . '^' . preg_quote(self::URL, $delimiter) . '|(?:' . substr($pattern, 1, $end - 1) . ')' . substr($pattern, $end);
    }
}
