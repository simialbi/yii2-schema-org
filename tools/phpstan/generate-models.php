<?php

/**
 * Generates all schema.org models into `tools/phpstan/generated`, so that PHPStan knows the classes which do not
 * exist in the repository. Run by `composer phpstan`.
 */

use simialbi\yii2\schemaorg\commands\ModelsController;
use yii\console\Application;
use yii\console\ExitCode;

define('YII_DEBUG', true);

$root = dirname(__DIR__, 2);

require_once $root . '/vendor/autoload.php';
require_once $root . '/vendor/yiisoft/yii2/Yii.php';

/** @var array<string, mixed> $config */
$config = require __DIR__ . '/config.php';
$app = new Application($config);

// Without the progress output: two lines per generated class
$controller = new class ('models', $app->getModule('schema')) extends ModelsController {
    public function stdout($string): int
    {
        return 0;
    }
};

$namespaces = [
    'models' => 'simialbi\yii2\schemaorg\models',
    'test-schemas' => 'tests\schemas'
];

foreach ($namespaces as $folder => $namespace) {
    $exitCode = $controller->runAction('generate', [
        'namespace' => $namespace,
        'folder' => __DIR__ . '/generated/' . $folder,
        'removeOld' => true
    ]);
    if ($exitCode !== ExitCode::OK) {
        exit($exitCode);
    }
}
