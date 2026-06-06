<?php

namespace tuzelko\yii\localization\tests\fixtures;

use tuzelko\yii\localization\LocalizableBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Same storage as {@see Article}, but with every behavior name overridden — proves the relation,
 * virtual property and attribute set are configurable, not hardcoded.
 */
class CustomArticle extends ActiveRecord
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
                'relation'   => 'translations',
                'property'   => 'i18n',
                'attributes' => ['title'],
            ],
        ];
    }

    public function getTranslations(): ActiveQuery
    {
        return $this->hasMany(ArticleLocalization::class, ['article_id' => 'id']);
    }
}