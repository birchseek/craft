<?php

namespace birchseek\craft\webhook;

use birchseek\craft\articles\Article;
use birchseek\craft\articles\EntryWriter;
use birchseek\craft\articles\SetupException;
use Craft;
use Throwable;

/**
 * Checks a delivery and gives the answer for it. The rules are at https://birchseek.com/docs/webhook/
 */
final class Receiver
{
    private const NAME = 'craft/1.0.0';

    public function __construct(
        private readonly string $secret,
        private readonly EntryWriter $writer,
        private readonly DeliveryLog $log,
    ) {
    }

    public function receive(string $method, string $signature, string $deliveryId, string $body): Answer
    {
        if ($method !== 'POST') {
            return Answer::error(405, 'Use POST.');
        }

        if (!Signature::isValid($signature, $body, $this->secret, time())) {
            return Answer::error(401, 'The signature is not valid.');
        }

        $payload = json_decode($body, true);

        if (!is_array($payload)) {
            return Answer::error(400, 'The body is not valid JSON.');
        }

        return match ($payload['event'] ?? null) {
            'ping' => Answer::ok(['receiver' => self::NAME]),
            'article.published' => $this->receiveArticle($payload, $deliveryId),
            default => Answer::error(400, 'The event is not known.'),
        };
    }

    private function receiveArticle(array $payload, string $deliveryId): Answer
    {
        try {
            $article = Article::fromPayload($payload['article'] ?? null);

            if (($payload['test'] ?? false) === true) {
                $this->writer->checkSettings();

                return Answer::ok(['test' => true]);
            }
        } catch (InvalidPayloadException $e) {
            return Answer::error(400, $e->getMessage());
        } catch (SetupException $e) {
            return Answer::error(500, $e->getMessage());
        }

        // BirchSeek can send a delivery again while the first request still copies images.
        $mutex = Craft::$app->getMutex();

        if (!$mutex->acquire('birchseek', 25)) {
            return Answer::error(500, 'Another delivery is in progress.');
        }

        try {
            return Answer::ok($this->log->findResult($deliveryId) ?? $this->save($article, $deliveryId));
        } catch (Throwable $e) {
            Craft::error($e, 'birchseek');
            $this->log->addFailure($deliveryId, $article->title, $e->getMessage());

            return Answer::error(500, $e instanceof SetupException ? $e->getMessage() : 'Craft could not save the article.');
        } finally {
            $mutex->release('birchseek');
        }
    }

    private function save(Article $article, string $deliveryId): array
    {
        $result = $this->writer->write($article);

        $this->log->addSuccess($deliveryId, $article->title, $result);

        return $result;
    }
}
