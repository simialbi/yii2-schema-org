<?php
/**
 * @link https://github.com/simialbi/yii2-schema-org
 * @copyright Copyright (c) 2017 Simon Karlen
 * @license MIT
 */

namespace simialbi\yii2\schemaorg;

use simialbi\yii2\schemaorg\helpers\JsonLDHelper;
use Yii;
use yii\base\BootstrapInterface;
use yii\base\Event;
use yii\web\View;

/**
 * Class Module
 *
 * @package simialbi\yii2\schemaorg
 * @author Simon Karlen <simi.albi@outlook.com>
 */
class Module extends \yii\base\Module implements BootstrapInterface
{
    /**
     * @var string the namespace that controller classes are in.
     */
    public $controllerNamespace = 'simialbi\yii2\schemaorg\controllers';

    /**
     * @var boolean automatically add ld+json data for breadcrumbs
     */
    public bool $autoCreate = false;

    /**
     * @var boolean automatically render ld+json data (where: see [[renderPosition]])
     */
    public bool $autoRender = false;

    /**
     * @var int where [[autoRender]] puts the ld+json data: [[POS_END]] (end of body, default) or
     * [[POS_HEAD]]. In the head, the data is added when the page ends, so models added while rendering the
     * layout and its content are included.
     */
    public int $renderPosition = View::POS_END;

    /**
     * @var boolean merge models into one script tag (one `@graph`)
     */
    public bool $mergeModels = false;

    /**
     * @inheritdoc
     */
    public function bootstrap($app): void
    {
        if ($app instanceof \yii\console\Application) {
            $this->controllerNamespace = 'simialbi\yii2\schemaorg\commands';

            // Backwards compatibility
            $app->urlManager->addRules([
                '/' . $this->id . '/schema-org/<action>' => $this->id . '/models/<action>',
                '/' . $this->id . '/schema-org/index' => $this->id . '/models/generate',
                '/' . $this->id . '/schema-org' => $this->id . '/models/generate'
            ]);
        } else {
            if ($this->autoCreate) {
                Yii::$app->view->on(View::EVENT_END_BODY, function () {
                    JsonLDHelper::addBreadCrumbList();
                });
            }
            if ($this->autoRender && $this->renderPosition === View::POS_END) {
                // View::endPage() triggers EVENT_END_PAGE after the body is rendered and before the head placeholder
                // is replaced with renderHeadHtml(), which outputs the meta tags as they are.
                Yii::$app->view->on(View::EVENT_END_PAGE, function (Event $event) {
                    $html = JsonLDHelper::renderString($this->mergeModels);
                    if ($html !== '' && $event->sender instanceof View) {
                        $event->sender->metaTags['schema-org-ld+json'] = rtrim($html);
                    }
                });
            } elseif ($this->autoRender) {
                Yii::$app->view->on(View::EVENT_END_BODY, function () {
                    JsonLDHelper::render($this->mergeModels);
                });
            }
        }
    }
}
