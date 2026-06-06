<?php

namespace tuzelko\yii\localization\tests\fixtures;

use tuzelko\yii\localization\LocalizationValidator;
use yii\base\Model;

/**
 * Form with only the {@see LocalizationValidator} and no `required` rule — used to prove the validator
 * skips empty values (presence is the form's separate concern).
 */
class OptionalLocalizationForm extends Model
{
    public mixed $localization = null;

    public function rules(): array
    {
        return [
            [['localization'], LocalizationValidator::class, 'model' => new Article()],
        ];
    }
}