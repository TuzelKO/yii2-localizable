<?php

namespace tuzelko\yii\localization;

use yii\base\InvalidConfigException;
use yii\db\ActiveRecord;
use yii\validators\Validator;

/**
 * Validates a {default, values} localization payload as a native form rule, pointing at a localizable
 * model whose LocalizableBehavior supplies the row class and field list (so the form restates neither):
 *
 *   [['localization'], LocalizationValidator::class, 'model' => new Article()]
 *
 * Being a plain rule, it keeps the usual knobs (on / when / skipOnEmpty / message). Presence is a
 * separate `required` rule on the form.
 */
class LocalizationValidator extends Validator
{
    /** A localizable model instance whose LocalizableBehavior carries the row class and field rules. */
    public ActiveRecord $model;

    /**
     * @throws InvalidConfigException
     */
    public function init(): void
    {
        parent::init();
        if (!isset($this->model)) {
            throw new InvalidConfigException('LocalizationValidator requires a "model".');
        }
    }

    /**
     * @throws InvalidConfigException
     */
    public function validateAttribute($model, $attribute): void
    {
        foreach ($this->localizable()->validatePayload($model->$attribute) as $error) {
            $this->addError($model, $attribute, $error);
        }
    }

    /**
     * @throws InvalidConfigException
     */
    private function localizable(): LocalizableBehavior
    {
        foreach ($this->model->getBehaviors() as $behavior) {
            if ($behavior instanceof LocalizableBehavior) {
                return $behavior;
            }
        }

        throw new InvalidConfigException($this->model::class . ' has no LocalizableBehavior.');
    }
}