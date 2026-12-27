<?php

namespace birchseek\craft\articles;

use craft\db\Query;
use craft\helpers\Db;

/**
 * Which entry belongs to which BirchSeek article, and what the head of its page shows
 */
final class ArticleRecords
{
    public const TABLE = '{{%birchseek_articles}}';

    public static function entryId(string $articleId): ?int
    {
        return (new Query())->select('entryId')->from(self::TABLE)->where(['articleId' => $articleId])->scalar() ?: null;
    }

    /**
     * @return array{jsonLd: ?string, seoTitle: string, seoDescription: string}|null
     */
    public static function page(int $entryId): ?array
    {
        return (new Query())
            ->select(['jsonLd', 'seoTitle', 'seoDescription'])
            ->from(self::TABLE)
            ->where(['entryId' => $entryId])
            ->one() ?: null;
    }

    public static function save(Article $article, int $entryId): void
    {
        Db::upsert(self::TABLE, [
            'articleId' => $article->id,
            'entryId' => $entryId,
            'jsonLd' => $article->jsonLd,
            'seoTitle' => $article->seoTitle,
            'seoDescription' => $article->description,
        ]);
    }
}
