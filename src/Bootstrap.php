<?php

namespace tuzelko\yii\localization;

use yii\base\BootstrapInterface;
use yii\base\Application;
use yii\i18n\PhpMessageSource;

/**
 * Auto-registers the `localization` message category so the extension's own validation messages are
 * translated out of the box. Wired through composer's `extra.bootstrap`, so a consuming app gets it
 * without touching its config. An app that already defines a `localization` translation wins — this
 * never overwrites an existing one.
 */
class Bootstrap implements BootstrapInterface
{
    public function bootstrap($app): void
    {
        if (!$app instanceof Application) {
            return;
        }

        if (isset($app->i18n->translations['localization'])) {
            return;
        }

        $app->i18n->translations['localization'] = [
            'class'          => PhpMessageSource::class,
            'sourceLanguage' => 'en',
            'basePath'       => __DIR__ . '/messages',
        ];
    }
}