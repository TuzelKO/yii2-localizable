<?php

namespace tuzelko\yii\localization\tests\fixtures;

use tuzelko\yii\localization\LocalizableBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Localizable owner. Its `title` / `description` are virtualized by the behavior and backed by rows
 * in {@see ArticleLocalization}.
 *
 * @property int    $id
 * @property string $title       Virtual — resolved for the current language.
 * @property string $description Virtual — resolved for the current language.
 * @property array  $localization
 *
 * @property-read ArticleLocalization[] $localizations
 */
class Article extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'article';
    }

    public function behaviors(): array
    {
        return [
            'localizable' => [
                'class'      => LocalizableBehavior::class,
                'attributes' => ['title', 'description'],
            ],
        ];
    }

    public function getLocalizations(): ActiveQuery
    {
        return $this->hasMany(ArticleLocalization::class, ['article_id' => 'id']);
    }
}