<?php

namespace tuzelko\yii\localization\tests\fixtures;

use yii\db\ActiveRecord;

/**
 * One localization row per language for an {@see Article}. These field rules are what the behavior
 * runs the staged payload against.
 *
 * @property int         $id
 * @property int         $article_id
 * @property string      $lang
 * @property int         $is_default
 * @property string      $title
 * @property string|null $description
 */
class ArticleLocalization extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'article_localization';
    }

    public function rules(): array
    {
        return [
            [['lang', 'title'], 'required'],
            [['lang'], 'string', 'max' => 5],
            [['title'], 'string', 'max' => 255],
            [['description'], 'string'],
            [['description'], 'default', 'value' => null],
        ];
    }
}