<?php

namespace birchseek\craft\webhook;

use craft\helpers\UrlHelper;

/**
 * The address that BirchSeek posts to
 */
final class Endpoint
{
    public const PATH = 'birchseek/deliver';

    public static function url(): string
    {
        // BirchSeek posts over https only.
        return UrlHelper::siteUrl(self::PATH, null, 'https');
    }
}
