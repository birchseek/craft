<?php

namespace birchseek\craft\articles;

use birchseek\craft\images\Image;
use birchseek\craft\images\ImageLibrary;
use birchseek\craft\models\Settings;
use Craft;
use craft\base\Element;
use craft\base\FieldInterface;
use craft\elements\Entry;
use craft\elements\User;
use craft\fields\BaseRelationField;
use craft\helpers\DateTimeHelper;
use craft\models\EntryType;
use craft\models\Section;

/**
 * Creates and updates the entry of an article
 */
final class EntryWriter
{
    public function __construct(private readonly Settings $settings, private readonly ImageLibrary $images)
    {
    }

    /**
     * @throws SetupException
     */
    public function checkSettings(): void
    {
        $this->target();
        $this->author();
    }

    /**
     * @return array{id: string, status: string, url: string|null}
     */
    public function write(Article $article): array
    {
        [$section, $entryType] = $this->target();
        $siteId = $this->siteId($section, $article->locale);

        // A deleted entry is in the trash, and this query does not find it.
        $entryId = ArticleRecords::entryId($article->id);
        $entry = $entryId ? Entry::find()->id($entryId)->site('*')->preferSites([$siteId])->unique()->status(null)->one() : null;
        $entry ??= $this->create($article, $section, $entryType, $siteId);

        // Also for an entry whose author was deleted: Craft does not save it without one.
        if (!$entry->getAuthorIds()) {
            $entry->setAuthorId($this->author()->id);
        }

        $this->setContent($entry, $article);
        $entry->setRevisionNotes('Received from BirchSeek.');

        if ($entry->enabled && $entry->getEnabledForSite()) {
            $entry->setScenario(Element::SCENARIO_LIVE);
        }

        Craft::$app->getDb()->transaction(function() use ($entry, $article): void {
            if (!Craft::$app->getElements()->saveElement($entry)) {
                throw new SetupException('Craft did not accept the entry. ' . implode(' ', $entry->getFirstErrors()));
            }

            ArticleRecords::save($article, $entry->id);
        });

        return [
            'id' => (string)$entry->id,
            'status' => $entry->getStatus() === Entry::STATUS_LIVE ? 'published' : 'draft',
            'url' => $entry->getUrl(),
        ];
    }

    /**
     * An entry with the values that an update does not change.
     */
    private function create(Article $article, Section $section, EntryType $entryType, int $siteId): Entry
    {
        $entry = new Entry();
        $entry->sectionId = $section->id;
        $entry->setTypeId($entryType->id);
        $entry->siteId = $siteId;
        $entry->slug = $article->slug;
        $entry->postDate = DateTimeHelper::toDateTime(min($article->publishedAt ?? time(), time())) ?: null;
        $entry->enabled = $this->settings->publish;

        $tags = $this->field($entry, 'tags');

        if ($tags instanceof BaseRelationField) {
            $entry->setFieldValue($tags->handle, (new TagElements($tags, $siteId))->findOrCreate($article->tags));
        }

        return $entry;
    }

    /**
     * Sets what each delivery replaces.
     */
    private function setContent(Entry $entry, Article $article): void
    {
        $copy = fn(string $url, string $alt): ?Image => $this->images->copy($url, $article->imageHashes[$url] ?? '', $alt);

        $entry->title = $article->title;
        $image = $article->imageUrl === '' ? null : $copy($article->imageUrl, $article->imageAlt);
        $values = [
            'summary' => fn(FieldInterface $field) => FieldOptions::isHtml($field)
                ? '<p>' . htmlspecialchars($article->summary) . '</p>'
                : $article->summary,
            'seoTitle' => fn() => $article->seoTitle,
            'seoDescription' => fn() => $article->description,
            'image' => fn() => $image ? [$image->id] : null,
            'body' => fn(FieldInterface $field) => FieldOptions::isHtml($field) || $this->settings->plainTextFormat === 'html'
                ? ArticleBody::html($article->html, $copy, FieldOptions::isHtml($field))
                : ArticleBody::markdown($article->markdown, $copy),
            'seo' => fn(FieldInterface $field) => SeomaticValue::from(
                $article,
                $image,
                $entry->getFieldValue($field->handle)?->toArray() ?? [],
            ),
        ];

        foreach ($values as $part => $value) {
            $field = $this->field($entry, $part);
            $value = $field ? $value($field) : null;

            if ($value !== null) {
                $entry->setFieldValue($field->handle, $value);
            }
        }
    }

    /**
     * The field of the entry that takes a part of the article. A person can move an entry to another type.
     */
    private function field(Entry $entry, string $part): ?FieldInterface
    {
        $handle = $this->settings->fields[$part] ?? '';

        return $handle === '' ? null : $entry->getFieldLayout()?->getFieldByHandle($handle);
    }

    /**
     * The site for the language of the article, or else the first site of the section.
     */
    private function siteId(Section $section, string $locale): int
    {
        $siteIds = $section->getSiteIds();
        $languages = [];

        foreach ($siteIds as $siteId) {
            $languages[$siteId] = strtolower((string)Craft::$app->getSites()->getSiteById($siteId)?->language);
        }

        $locale = strtolower($locale);
        $primary = Craft::$app->getSites()->getPrimarySite()->id;

        return (int)(array_search($locale, $languages, true)
            ?: array_search(explode('-', $locale)[0], array_map(fn(string $language) => explode('-', $language)[0], $languages), true)
            ?: (in_array($primary, $siteIds, false) ? $primary : $siteIds[0]));
    }

    /**
     * @return array{Section, EntryType}
     */
    private function target(): array
    {
        [$section, $entryType] = $this->settings->target() ?? throw new SetupException('Select a section and an entry type in the BirchSeek settings.');

        if (($this->settings->fields['body'] ?? '') === '') {
            throw new SetupException('Select a text field in the BirchSeek settings.');
        }

        return [$section, $entryType];
    }

    private function author(): User
    {
        return $this->settings->author() ?? throw new SetupException('Select an author in the BirchSeek settings.');
    }
}
