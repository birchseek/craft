<?php

namespace birchseek\craft\controllers;

use birchseek\craft\articles\EntryWriter;
use birchseek\craft\images\ImageLibrary;
use birchseek\craft\Plugin;
use birchseek\craft\webhook\DeliveryLog;
use birchseek\craft\webhook\Receiver;
use Craft;
use craft\web\Controller;
use yii\web\Response;

/**
 * The endpoint that BirchSeek posts to
 */
final class DeliverController extends Controller
{
    /**
     * The signature takes the place of a CSRF token.
     */
    public $enableCsrfValidation = false;

    protected array|bool|int $allowAnonymous = self::ALLOW_ANONYMOUS_LIVE | self::ALLOW_ANONYMOUS_OFFLINE;

    public function actionIndex(): Response
    {
        $settings = Plugin::getInstance()->getSettings();
        $receiver = new Receiver(
            $settings->parsedSecret(),
            new EntryWriter($settings, new ImageLibrary($settings->volume)),
            new DeliveryLog(),
        );
        $headers = $this->request->getHeaders();
        $answer = $receiver->receive(
            $this->request->getMethod(),
            (string)$headers->get('X-BirchSeek-Signature'),
            (string)$headers->get('X-BirchSeek-Delivery-Id'),
            $this->request->getRawBody(),
        );

        Craft::$app->getResponse()->setNoCacheHeaders();

        return $this->asJson($answer->body)->setStatusCode($answer->status);
    }
}
