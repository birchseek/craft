<?php

namespace birchseek\craft\migrations;

use birchseek\craft\articles\ArticleRecords;
use birchseek\craft\webhook\DeliveryLog;
use craft\db\Migration;
use craft\db\Table;

final class Install extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable(ArticleRecords::TABLE, [
            'articleId' => $this->char(36)->notNull(),
            'entryId' => $this->integer()->notNull(),
            'jsonLd' => $this->mediumText(),
            'seoTitle' => $this->text(),
            'seoDescription' => $this->text(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
            'PRIMARY KEY([[articleId]])',
        ]);
        $this->addForeignKey(null, ArticleRecords::TABLE, 'entryId', Table::ENTRIES, 'id', 'CASCADE');

        $this->createTable(DeliveryLog::TABLE, [
            'id' => $this->primaryKey(),
            'deliveryId' => $this->string()->notNull(),
            'title' => $this->text(),
            'result' => $this->text(),
            'error' => $this->text(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);
        $this->createIndex(null, DeliveryLog::TABLE, 'deliveryId');

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(DeliveryLog::TABLE);
        $this->dropTableIfExists(ArticleRecords::TABLE);

        return true;
    }
}
