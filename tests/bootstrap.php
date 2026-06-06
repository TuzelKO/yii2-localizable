<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$app = new \yii\console\Application([
    'id'         => 'test',
    'basePath'   => __DIR__,
    'components' => [
        'db' => [
            'class' => \yii\db\Connection::class,
            'dsn'   => 'sqlite::memory:',
        ],
    ],
]);

// Register the extension's i18n message source exactly as the composer bootstrap would in a real app.
(new \tuzelko\yii\localization\Bootstrap())->bootstrap($app);

\Yii::$app->db->createCommand(
    'CREATE TABLE article (
        id INTEGER PRIMARY KEY AUTOINCREMENT
    )'
)->execute();

\Yii::$app->db->createCommand(
    'CREATE TABLE article_localization (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        article_id  INTEGER NOT NULL,
        lang        TEXT NOT NULL,
        is_default  INTEGER NOT NULL DEFAULT 0,
        title       TEXT NOT NULL DEFAULT \'\',
        description TEXT DEFAULT NULL
    )'
)->execute();