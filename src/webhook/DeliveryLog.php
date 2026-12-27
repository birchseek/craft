<?php

namespace birchseek\craft\webhook;

use craft\db\Query;
use craft\helpers\DateTimeHelper;
use craft\helpers\Db;
use craft\helpers\Json;
use DateTime;

/**
 * The last 100 deliveries: to answer a repeated one with the same result, and to show the last one in the settings
 */
final class DeliveryLog
{
    public const TABLE = '{{%birchseek_deliveries}}';

    private const KEEP = 100;

    public function findResult(string $deliveryId): ?array
    {
        if ($deliveryId === '') {
            return null;
        }

        $result = (new Query())
            ->select('result')
            ->from(self::TABLE)
            ->where(['deliveryId' => $deliveryId, 'error' => null])
            ->scalar();

        return $result ? Json::decode($result) : null;
    }

    public function addSuccess(string $deliveryId, string $title, array $result): void
    {
        $this->add(['deliveryId' => $deliveryId, 'title' => $title, 'result' => Json::encode($result)]);
    }

    public function addFailure(string $deliveryId, string $title, string $error): void
    {
        $this->add(['deliveryId' => $deliveryId, 'title' => $title, 'error' => $error]);
    }

    /**
     * @return array{time: DateTime, title: string, result: ?array, error: ?string}|null
     */
    public function latest(): ?array
    {
        $row = (new Query())->from(self::TABLE)->orderBy(['id' => SORT_DESC])->one();

        return $row ? [
            'time' => DateTimeHelper::toDateTime($row['dateCreated']) ?: new DateTime(),
            'title' => $row['title'],
            'result' => $row['result'] ? Json::decode($row['result']) : null,
            'error' => $row['error'],
        ] : null;
    }

    private function add(array $columns): void
    {
        Db::insert(self::TABLE, $columns);

        $newestOld = (new Query())->select('id')->from(self::TABLE)->orderBy(['id' => SORT_DESC])->offset(self::KEEP)->scalar();

        if ($newestOld) {
            Db::delete(self::TABLE, ['<=', 'id', $newestOld]);
        }
    }
}
