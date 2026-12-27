<?php

namespace birchseek\craft\articles;

use Craft;
use craft\elements\Category;
use craft\elements\Tag;
use craft\fields\BaseRelationField;
use craft\fields\Categories;
use craft\helpers\Db;
use RuntimeException;

/**
 * Finds the categories or tags for a field by title, and makes the ones that do not exist
 */
final class TagElements
{
    public function __construct(private readonly BaseRelationField $field, private readonly int $siteId)
    {
    }

    /**
     * @param string[] $titles
     * @return int[]
     */
    public function findOrCreate(array $titles): array
    {
        $groupUid = explode(':', (string)$this->field->source)[1] ?? '';
        $isCategory = $this->field instanceof Categories;
        $group = $isCategory
            ? Craft::$app->getCategories()->getGroupByUid($groupUid)
            : Craft::$app->getTags()->getTagGroupByUid($groupUid);

        if (!$group) {
            return [];
        }

        $class = $isCategory ? Category::class : Tag::class;

        return array_values(array_unique(array_map(fn(string $title) => $this->id($class, $group->id, trim($title)), $titles)));
    }

    /**
     * @param class-string<Category|Tag> $class
     */
    private function id(string $class, int $groupId, string $title): int
    {
        $title = mb_substr($title, 0, 255);
        $element = $class::find()->groupId($groupId)->siteId($this->siteId)->status(null)->title(Db::escapeParam($title))->one();

        if (!$element) {
            $element = new $class();
            $element->groupId = $groupId;
            $element->siteId = $this->siteId;
            $element->title = $title;

            if (!Craft::$app->getElements()->saveElement($element)) {
                throw new RuntimeException("Could not make the tag \"$title\". " . implode(' ', $element->getFirstErrors()));
            }
        }

        return $element->id;
    }
}
