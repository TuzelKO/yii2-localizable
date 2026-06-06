<?php

namespace tuzelko\yii\localization\tests\fixtures;

use tuzelko\yii\localization\LocalizationValidator;
use yii\base\Model;

/**
 * Form using {@see LocalizationValidator} as a native rule, pointing at an {@see Article} for the row
 * class and field rules.
 */
class ArticleForm extends Model
{
    public mixed $localization = null;

    public function rules(): array
    {
        return [
            [['localization'], 'required'],
            [['localization'], LocalizationValidator::class, 'model' => new Article()],
        ];
    }
}