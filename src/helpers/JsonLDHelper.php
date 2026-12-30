<?php
/**
 * @link https://github.com/nirvana-msu/yii2-jsonld-helper
 * @link https://github.com/simialbi/yii2-schema-org
 * @copyright Copyright (c) 2016 Alexander Stepanov
 * @copyright Copyright (c) 2017 Simon Karlen
 * @license MIT
 */

namespace simialbi\yii2\schemaorg\helpers;

use simialbi\yii2\schemaorg\models\Model;
use Yii;
use yii\base\InvalidArgumentException;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\log\Logger;

/**
 * Helper class for registering structured data markup in JSON-LD format
 *
 * @author Alexander Stepanov <student_vmk@mail.ru>
 * @author Simon Karlen <simi.albi@outlook.com>
 * @author Mehdi Achour <machour@gmail.com>
 */
class JsonLDHelper
{
    /**
     * @var Model[] Keeps schema org models wich will be displayed on page
     */
    private static array $_models = [];

    /**
     * Adds BreadcrumbList schema.org markup based on the application view `breadcrumbs` parameter. Left out with
     * fewer than two entries: Google requires at least two, and one entry (the current page) says nothing.
     * @throws \yii\base\InvalidConfigException
     */
    public static function addBreadCrumbList(): void
    {
        if (!class_exists('\simialbi\yii2\schemaorg\models\BreadcrumbList')) {
            return;
        }

        $view = Yii::$app->view;

        $breadcrumbs = ArrayHelper::getValue($view->params, 'breadcrumbs', []);
        if (!is_array($breadcrumbs) || count($breadcrumbs) < 2) {
            return;
        }
        /** @var \simialbi\yii2\schemaorg\models\BreadcrumbList $breadcrumbList */
        $breadcrumbList = Yii::createObject([
            'class' => 'simialbi\yii2\schemaorg\models\BreadcrumbList'
        ]);
        $items = [];
        $position = 1;
        /** @var string|array{label?: string, url?: string|array<array-key, mixed>, ...<array-key, mixed>} $breadcrumb */
        foreach ($breadcrumbs as $breadcrumb) {
            /** @var \simialbi\yii2\schemaorg\models\ListItem $listItem */
            $listItem = Yii::createObject([
                'class' => 'simialbi\yii2\schemaorg\models\ListItem',
                'position' => $position++
            ]);
            if (is_array($breadcrumb)) {
                $listItem->item = [
                    '@id' => Url::to(ArrayHelper::getValue($breadcrumb, 'url', ''), true),
                    'name' => ArrayHelper::getValue($breadcrumb, 'label', '')
                ];
            } else {
                $listItem->item = [
                    '@id' => Yii::$app->request->absoluteUrl,
                    'name' => $breadcrumb
                ];
            }
            $items[] = $listItem;
        }
        $breadcrumbList->itemListElement = $items;

        self::add($breadcrumbList);
    }

    /**
     * Add model to json+ld rendering queue
     *
     * @param Model $model
     */
    public static function add(Model $model): void
    {
        self::$_models[] = $model;
    }

    /**
     * Outputs the ld+json script tag(s) for all queued models and empties the queue.
     *
     * @param boolean $merge whether to output one script tag with all models in an `@graph` instead of one tag per model
     *
     * @return void
     */
    public static function render(bool $merge = false): void
    {
        echo self::renderString($merge);
    }

    /**
     * Returns the ld+json script tag(s) of all queued models and empties the queue.
     *
     * @param boolean $merge one script tag with all models in an `@graph` instead of one tag per model
     *
     * @return string the script tag(s), each followed by a line break; empty when nothing is queued
     */
    public static function renderString(bool $merge = false): string
    {
        if (empty(self::$_models)) {
            return '';
        }

        $data = $merge
            ? [[
                '@context' => 'https://schema.org',
                '@graph' => array_map(function (Model $model): array {
                    return $model->toArray();
                }, self::$_models)
            ]]
            : array_map(function (Model $model): array {
                return $model->toJsonLDArray();
            }, self::$_models);
        self::$_models = [];

        $html = '';
        foreach ($data as $item) {
            try {
                $html .= Html::script(
                    Json::encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG),
                    ['type' => 'application/ld+json']
                ) . "\n";
            } catch (InvalidArgumentException $e) {
                $logger = Yii::$app->log->logger;
                $logger->log($e->getMessage(), Logger::LEVEL_ERROR);
            }
        }

        return $html;
    }
}
