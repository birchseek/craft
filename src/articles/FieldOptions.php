<?php

namespace birchseek\craft\articles;

use craft\base\FieldInterface;
use craft\fields\Assets;
use craft\fields\Categories;
use craft\fields\PlainText;
use craft\fields\Tags;
use craft\htmlfield\HtmlField;
use craft\models\EntryType;
use yii\db\Schema;

/**
 * The fields of an entry type that can take each part of an article
 */
final class FieldOptions
{
    public const PARTS = ['body', 'summary', 'image', 'tags', 'seo', 'seoTitle', 'seoDescription'];

    /**
     * @return array<string, array<string, string>> The field names, by part and field handle
     */
    public static function forEntryType(EntryType $entryType): array
    {
        $options = array_fill_keys(self::PARTS, []);

        foreach ($entryType->getFieldLayout()->getCustomFields() as $field) {
            foreach (self::PARTS as $part) {
                if (self::fits($part, $field)) {
                    $options[$part][$field->handle] = $field->name;
                }
            }
        }

        return $options;
    }

    /**
     * Whether the field saves HTML, as CKEditor and Redactor do.
     */
    public static function isHtml(FieldInterface $field): bool
    {
        return $field instanceof HtmlField;
    }

    private static function fits(string $part, FieldInterface $field): bool
    {
        return match ($part) {
            'body' => self::isHtml($field) || self::isText($field),
            'summary' => self::isHtml($field) || $field instanceof PlainText,
            'image' => $field instanceof Assets,
            'tags' => $field instanceof Categories || $field instanceof Tags,
            'seo' => $field::class === SeomaticValue::FIELD,
            default => $field instanceof PlainText,
        };
    }

    /**
     * Plain text, or a text field of another plugin, such as one for Markdown.
     */
    private static function isText(FieldInterface $field): bool
    {
        return $field instanceof PlainText
            || (!str_starts_with($field::class, 'craft\\') && $field::class !== SeomaticValue::FIELD && $field::dbType() === Schema::TYPE_TEXT);
    }
}
