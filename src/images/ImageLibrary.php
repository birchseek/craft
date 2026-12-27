<?php

namespace birchseek\craft\images;

use Craft;
use craft\elements\Asset;
use craft\helpers\FileHelper;
use craft\helpers\UrlHelper;
use craft\models\Volume;
use GuzzleHttp\RequestOptions;
use RuntimeException;
use Throwable;

/**
 * Copies images from BirchSeek into a volume
 */
final class ImageLibrary
{
    private const HOST = 'api.birchseek.com';

    private const FOLDER = 'birchseek';

    private const EXTENSIONS = [
        'image/webp' => 'webp',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024;

    private const TIMEOUT_SECONDS = 10;

    /**
     * For all images of a delivery. BirchSeek waits 30 seconds for the answer.
     */
    private const TOTAL_SECONDS = 20;

    private readonly ?Volume $volume;

    private readonly float $deadline;

    /**
     * @param string $volumeUid Empty to leave all images on BirchSeek
     */
    public function __construct(string $volumeUid)
    {
        $this->volume = $volumeUid !== '' ? Craft::$app->getVolumes()->getVolumeByUid($volumeUid) : null;
        $this->deadline = microtime(true) + self::TOTAL_SECONDS;
    }

    /**
     * @param string $sha256 The hash of the file when it is known, or an empty string
     * @return Image|null Null when the URL is not a BirchSeek image or the copy failed
     */
    public function copy(string $url, string $sha256, string $alt): ?Image
    {
        if (!$this->volume || !self::isAllowed($url)) {
            return null;
        }

        try {
            return $this->find($sha256) ?? $this->store($this->download($url), $alt);
        } catch (Throwable $e) {
            Craft::warning("Could not copy the image $url: {$e->getMessage()}", 'birchseek');

            return null;
        }
    }

    public static function isAllowed(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && ($parts['host'] ?? '') === self::HOST
            && !isset($parts['port'])
            && !isset($parts['user']);
    }

    private function find(string $sha256): ?Image
    {
        if ($sha256 === '') {
            return null;
        }

        $asset = Asset::find()
            ->volumeId($this->volume->id)
            ->filename(array_map(fn(string $extension) => "$sha256.$extension", array_values(self::EXTENSIONS)))
            ->one();

        return $asset ? self::image($asset) : null;
    }

    private function download(string $url): string
    {
        if (microtime(true) > $this->deadline) {
            throw new RuntimeException('no time left for this delivery');
        }

        $response = Craft::createGuzzleClient()->get($url, [
            RequestOptions::ALLOW_REDIRECTS => false,
            RequestOptions::TIMEOUT => self::TIMEOUT_SECONDS,
            RequestOptions::HEADERS => ['Accept' => implode(', ', array_keys(self::EXTENSIONS))],
            RequestOptions::PROGRESS => function(int $total, int $received): void {
                if ($received > self::MAX_BYTES) {
                    throw new RuntimeException('the file is too large');
                }
            },
        ]);

        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException("HTTP status {$response->getStatusCode()}");
        }

        return (string)$response->getBody();
    }

    private function store(string $bytes, string $alt): Image
    {
        $info = @getimagesizefromstring($bytes);
        $extension = self::EXTENSIONS[$info ? $info['mime'] : ''] ?? throw new RuntimeException('the file is not an allowed image type');
        $sha256 = hash('sha256', $bytes);

        if ($image = $this->find($sha256)) {
            return $image;
        }

        $tempPath = Craft::$app->getPath()->getTempPath() . "/birchseek-$sha256.$extension";
        FileHelper::writeToFile($tempPath, $bytes);

        $asset = new Asset();
        $asset->setScenario(Asset::SCENARIO_CREATE);
        $asset->tempFilePath = $tempPath;
        $asset->setFilename("$sha256.$extension");
        $asset->title = mb_substr($alt, 0, 255) ?: 'BirchSeek';
        $asset->alt = $alt;
        $asset->setVolumeId($this->volume->id);
        $asset->newFolderId = Craft::$app->getAssets()->ensureFolderByFullPathAndVolume(self::FOLDER, $this->volume)->id;
        $asset->avoidFilenameConflicts = true;

        if (!Craft::$app->getElements()->saveElement($asset)) {
            throw new RuntimeException(implode(' ', $asset->getFirstErrors()));
        }

        return self::image($asset);
    }

    private static function image(Asset $asset): Image
    {
        $url = $asset->getUrl();

        return new Image($asset->id, $url === null ? null : UrlHelper::siteUrl($url), $asset->getWidth(), $asset->getHeight());
    }
}
