<?php

namespace birchseek\craft\models;

use birchseek\craft\articles\FieldOptions;
use Craft;
use craft\base\Model;
use craft\elements\User;
use craft\helpers\App;
use craft\models\EntryType;
use craft\models\Section;

/**
 * BirchSeek settings
 */
final class Settings extends Model
{
    /**
     * @var string The signing secret, or the name of an environment variable such as `$BIRCHSEEK_SECRET`
     */
    public string $secret = '';

    /**
     * @var bool Whether a new entry is enabled
     */
    public bool $publish = false;

    /**
     * @var string The UID of the author of new entries
     */
    public string $author = '';

    /**
     * @var string `<section UID>_<entry type UID>`
     */
    public string $target = '';

    /**
     * @var array<string, string> Field handles, by the parts in [[FieldOptions::PARTS]]
     */
    public array $fields = [];

    /**
     * @var string What a body field without HTML gets: `markdown` or `html`
     */
    public string $plainTextFormat = 'markdown';

    /**
     * @var string The UID of the volume for the images. Empty leaves them on BirchSeek.
     */
    public string $volume = '';

    /**
     * @var bool Whether article pages get the description, Open Graph and canonical tags
     */
    public bool $metaTags = true;

    public function setAttributes($values, $safeOnly = true): void
    {
        // The settings page does not show the secret, so an empty field means "no change".
        if (trim((string)($values['secret'] ?? '')) === '') {
            unset($values['secret']);
        }

        // The element select gives an ID, and the project config needs a UID.
        $authorId = is_array($values['author'] ?? null) ? ($values['author'][0] ?? '') : ($values['author'] ?? null);

        if (is_numeric($authorId) || $authorId === '') {
            $values['author'] = $authorId ? User::find()->id($authorId)->status(null)->one()->uid ?? '' : '';
        }

        // The page has the fields of each entry type. Only the ones of the selected entry type are saved.
        if (isset($values['target'], $values['fields']) && !isset($values['fields']['body'])) {
            $values['fields'] = array_filter($values['fields'][$values['target']] ?? []);
        }

        parent::setAttributes($values, $safeOnly);
    }

    public function parsedSecret(): string
    {
        return (string)App::parseEnv($this->secret);
    }

    /**
     * @return array{Section, EntryType}|null
     */
    public function target(): ?array
    {
        [$sectionUid, $entryTypeUid] = explode('_', $this->target) + ['', ''];
        $section = $sectionUid !== '' ? Craft::$app->getEntries()->getSectionByUid($sectionUid) : null;

        foreach ($section?->getEntryTypes() ?? [] as $entryType) {
            if ($entryType->uid === $entryTypeUid) {
                return [$section, $entryType];
            }
        }

        return null;
    }

    public function author(): ?User
    {
        return $this->author === '' ? null : User::find()->uid($this->author)->status(null)->one();
    }

    /**
     * All sections with their entry types, for the settings page.
     *
     * @return array<int, array{value: string, label: string, fields: array<string, array<string, string>>}>
     */
    public function targets(): array
    {
        $targets = [];

        foreach (Craft::$app->getEntries()->getAllSections() as $section) {
            foreach ($section->type === Section::TYPE_SINGLE ? [] : $section->getEntryTypes() as $entryType) {
                $targets[] = [
                    'value' => "{$section->uid}_$entryType->uid",
                    'label' => Craft::t('site', $section->name) . ': ' . Craft::t('site', $entryType->name),
                    'fields' => FieldOptions::forEntryType($entryType),
                ];
            }
        }

        return $targets;
    }

    protected function defineRules(): array
    {
        return [
            [['author', 'target'], 'required'],
            [['plainTextFormat'], 'in', 'range' => ['markdown', 'html']],
            [['target'], function(): void {
                if ($this->target() === null) {
                    $this->addError('target', Craft::t('birchseek', 'Select a section and an entry type.'));
                }
            }],
            [['fields'], function(): void {
                if (($this->fields['body'] ?? '') === '') {
                    $this->addError('fields', Craft::t('birchseek', 'Select a field for the text.'));
                }
            }, 'skipOnEmpty' => false],
        ];
    }
}
