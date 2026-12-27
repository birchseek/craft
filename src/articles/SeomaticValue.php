<?php

namespace birchseek\craft\articles;

use birchseek\craft\images\Image;

/**
 * The value for the "SEO Settings" field of the SEOmatic plugin
 */
final class SeomaticValue
{
    public const FIELD = 'nystudio107\seomatic\fields\SeoSettings';

    /**
     * @param array $current The saved value. Its other settings stay.
     */
    public static function from(Article $article, ?Image $image, array $current): array
    {
        $vars = [
            'seoTitle' => $article->seoTitle,
            'seoDescription' => $article->description,
        ];
        $sources = [
            'seoTitleSource' => 'fromCustom',
            'seoDescriptionSource' => 'fromCustom',
        ];

        if ($image) {
            $sources += ['seoImageSource' => 'fromAsset', 'seoImageIds' => [$image->id]];
        } elseif ($article->imageUrl !== '') {
            $vars['seoImage'] = $article->imageUrl;
            $sources['seoImageSource'] = 'fromUrl';
        }

        return [
            'metaGlobalVars' => $vars + ($current['metaGlobalVars'] ?? []),
            'metaBundleSettings' => $sources + ($current['metaBundleSettings'] ?? []),
        ] + $current;
    }
}
