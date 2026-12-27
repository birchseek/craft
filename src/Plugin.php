<?php

namespace birchseek\craft;

use birchseek\craft\articles\ArticleHead;
use birchseek\craft\articles\VideoFilter;
use birchseek\craft\models\Settings;
use birchseek\craft\webhook\DeliveryLog;
use birchseek\craft\webhook\Endpoint;
use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterUrlRulesEvent;
use craft\htmlfield\events\ModifyPurifierConfigEvent;
use craft\htmlfield\HtmlField;
use craft\web\UrlManager;
use craft\web\View;
use yii\base\Event;

/**
 * BirchSeek plugin
 *
 * @method static Plugin getInstance()
 * @method Settings getSettings()
 */
final class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public bool $hasCpSettings = true;

    public function init(): void
    {
        parent::init();

        // CKEditor and Redactor fields both extend this class.
        Event::on(HtmlField::class, 'modifyPurifierConfig', static function(ModifyPurifierConfigEvent $event): void {
            VideoFilter::allowVideos($event->config);
        });

        if (!Craft::$app->getRequest()->getIsSiteRequest()) {
            return;
        }

        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_SITE_URL_RULES,
            static function(RegisterUrlRulesEvent $event): void {
                $event->rules[Endpoint::PATH] = 'birchseek/deliver';
            },
        );
        Event::on(View::class, View::EVENT_BEFORE_RENDER_PAGE_TEMPLATE, function(Event $event): void {
            ArticleHead::register($event->sender, $this->getSettings());
        });
    }

    protected function createSettingsModel(): Model
    {
        return new Settings();
    }

    protected function settingsHtml(): string
    {
        return Craft::$app->getView()->renderTemplate('birchseek/settings.twig', [
            'settings' => $this->getSettings(),
            'endpoint' => Endpoint::url(),
            'delivery' => (new DeliveryLog())->latest(),
        ]);
    }
}
