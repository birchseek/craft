<?php

$vendor = dirname(__DIR__) . '/vendor';

require "$vendor/autoload.php";
require "$vendor/craftcms/cms/lib/yii2/Yii.php";
require "$vendor/craftcms/cms/src/Craft.php";

// HTML Purifier keeps its cache in the runtime folder of the application.
new yii\console\Application([
    'id' => 'birchseek-tests',
    'basePath' => __DIR__,
    'runtimePath' => sys_get_temp_dir(),
]);
