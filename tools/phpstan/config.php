<?php

/**
 * Config of the console application which generates the models, also read by PHPStan (`applicationConfigs`).
 */

use simialbi\yii2\schemaorg\Module;

return [
    'id' => 'phpstan-models',
    'basePath' => __DIR__,
    'runtimePath' => __DIR__ . '/generated/runtime',
    'vendorPath' => dirname(__DIR__, 2) . '/vendor',
    'modules' => [
        'schema' => [
            'class' => Module::class
        ]
    ]
];
