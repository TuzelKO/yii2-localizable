<?php

namespace tuzelko\yii\localization\tests\fixtures;

use tuzelko\yii\localization\LocalizableBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Owner whose localization relation carries an extra on-condition — not a plain FK hasMany. The
 * behavior must reject it so row replacement never diverges from what the relation selects.
 */
class BadRelationArticle extends ActiveRecord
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
                'attributes' => ['title'],
            ],
        ];
    }

    public function getLocalizations(): ActiveQuery
    {
        return $this->hasMany(ArticleLocalization::class, ['article_id' => 'id'])
            ->onCondition(['lang' => 'en']);
    }
}