<?php

namespace birchseek\craft\articles;

use birchseek\craft\models\Settings;
use Craft;
use craft\elements\Asset;
use craft\elements\Entry;
use craft\web\View;

/**
 * The structured data and meta tags in the head of an article page
 */
final class ArticleHead
{
    public static function register(View $view, Settings $settings): void
    {
        $entry = Craft::$app->getUrlManager()->getMatchedElement();
        $page = $entry instanceof Entry ? ArticleRecords::page($entry->getCanonicalId()) : null;

        if (!$page) {
            return;
        }

        if ($page['jsonLd']) {
            $view->registerScript(
                str_replace('<', '\u003c', $page['jsonLd']),
                View::POS_HEAD,
                ['type' => 'application/ld+json'],
                'birchseek',
            );
        }

        if ($settings->metaTags && !Craft::$app->getPlugins()->isPluginEnabled('seomatic')) {
            self::registerMetaTags($view, $entry, $page, $settings->fields['image'] ?? '');
        }
    }

    private static function registerMetaTags(View $view, Entry $entry, array $page, string $imageField): void
    {
        $url = $entry->getUrl();
        $image = $imageField !== '' && $entry->getFieldLayout()?->getFieldByHandle($imageField)
            ? $entry->getFieldValue($imageField)->one()
            : null;
        $tags = [
            'og:type' => 'article',
            'og:title' => $page['seoTitle'] ?: $entry->title,
            'og:description' => $page['seoDescription'],
            'og:url' => $url,
            'og:image' => $image instanceof Asset ? $image->getUrl() : null,
        ];

        if ($page['seoDescription']) {
            $view->registerMetaTag(['name' => 'description', 'content' => $page['seoDescription']], 'description');
        }

        foreach (array_filter($tags) as $property => $content) {
            $view->registerMetaTag(['property' => $property, 'content' => $content], $property);
        }

        if ($url) {
            $view->registerLinkTag(['rel' => 'canonical', 'href' => $url], 'canonical');
        }
    }
}
