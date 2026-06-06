<?php

namespace tuzelko\yii\localization;

use RuntimeException;
use Throwable;
use Yii;
use yii\base\Behavior;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\BaseActiveRecord;

/**
 * Backs localized attributes with a per-language related table (one row per language, exactly one
 * flagged `is_default` as the fallback) instead of a JSON column, so the values stay plain, indexable
 * columns that can be searched and sorted.
 *
 * The localized fields are not columns on the owner; they are virtualized:
 *   $model->title          // string  — resolved for Yii::$app->language, falling back to the default
 *   $model->localization   // ['default' => <lang>, 'values' => [<lang> => ['title' => ...]]]
 *
 * Reads and writes both go through the singular `localization` virtual: get resolves the structure,
 * set stages it, and on save the rows are rebuilt with `is_default` set on the default language. This
 * is distinct from the plural `localizations` hasMany relation (the raw rows, for eager loading).
 *
 * @property ActiveRecord $owner
 */
class LocalizableBehavior extends Behavior
{
    /** hasMany relation on the owner returning the localization rows; sole source of the row class and link. */
    public string $relation = 'localizations';
    /** Virtual property carrying the structured {default, values} for read/write. */
    public string $property = 'localization';
    /** Localized attribute names stored per row, e.g. ['title'] or ['title', 'description']. */
    public array $attributes = [];

    /** Staged {default, values} pending persistence; null = not touched this request. */
    private ?array $staged = null;

    public function events(): array
    {
        return [
            Model::EVENT_BEFORE_VALIDATE          => 'beforeValidate',
            BaseActiveRecord::EVENT_AFTER_INSERT  => 'afterSave',
            BaseActiveRecord::EVENT_AFTER_UPDATE  => 'afterSave',
            BaseActiveRecord::EVENT_AFTER_DELETE  => 'afterDelete',
        ];
    }

    public function beforeValidate(): void
    {
        if ($this->staged === null) {
            if ($this->owner->getIsNewRecord()) {
                $this->owner->addError($this->relation, Yii::t('localization', 'Localizations are required.'));
            }
            return;
        }

        foreach ($this->validatePayload($this->staged) as $error) {
            $this->owner->addError($this->relation, $error);
        }
    }

    /** Validates a {default, values} payload against this model's localization config. */
    public function validatePayload(mixed $data): array
    {
        return self::validateData($data, $this->localizationClass(), $this->attributes);
    }

    /**
     * The owner's localization relation, the single source of the row class and FK link. It must be a
     * plain FK hasMany: a via/junction or extra on-condition would make the behavior's full row
     * replacement diverge from what the relation selects.
     *
     * @throws InvalidConfigException
     */
    private function relation(): ActiveQuery
    {
        /** @var ActiveQuery $relation */
        $relation = $this->owner->getRelation($this->relation);

        if ($relation->via !== null || !empty($relation->on)) {
            throw new InvalidConfigException(
                "Localization relation \"{$this->relation}\" must be a plain FK hasMany (no via / on-condition)."
            );
        }

        return $relation;
    }

    /** Row model class, read off the relation. */
    private function localizationClass(): string
    {
        return $this->relation()->modelClass;
    }

    /**
     * Validates the {default, values} payload: structure plus each language's values against the row
     * model's own rules. Delegating field checks to the model surfaces column violations as validation
     * errors here (→ 400) rather than as a save-time exception (→ 500). Returns a list of error
     * messages (empty = valid).
     */
    public static function validateData(mixed $data, string $localizationClass, array $attributes): array
    {
        if (!is_array($data)) {
            return [Yii::t('localization', 'Localizations must be an array with "default" and "values".')];
        }

        $default = $data['default'] ?? null;
        $values  = $data['values'] ?? null;

        if (!is_array($values) || $values === []) {
            return [Yii::t('localization', 'At least one localization is required.')];
        }
        if (!is_string($default) || $default === '' || !array_key_exists($default, $values)) {
            return [Yii::t('localization', 'The default language must be one of the provided localizations.')];
        }

        $errors = [];
        foreach ($values as $lang => $fields) {
            if (!is_string($lang) || $lang === '' || !is_array($fields)) {
                return [Yii::t('localization', 'Each localization must be keyed by a non-empty language code.')];
            }
            foreach (array_keys($fields) as $attr) {
                if (!in_array($attr, $attributes, true)) {
                    return [Yii::t('localization', 'Unknown localized attribute "{attr}".', ['attr' => $attr])];
                }
            }

            /** @var ActiveRecord $row */
            $row = new $localizationClass();
            $row->lang = $lang;
            foreach ($attributes as $attr) {
                $row->{$attr} = $fields[$attr] ?? null;
            }
            if (!$row->validate(array_merge(['lang'], $attributes))) {
                foreach ($row->getErrorSummary(false) as $message) {
                    $errors[] = "{$lang}: {$message}";
                }
            }
        }

        return $errors;
    }

    /**
     * Rebuilds the localization rows from the staged payload within a transaction, then refreshes the
     * relation and clears the staged payload so a later unrelated save() does not re-run the rebuild.
     *
     * @throws Throwable
     */
    public function afterSave(): void
    {
        if ($this->staged === null) {
            return;
        }

        $staged   = $this->staged;
        $owner    = $this->owner;
        $relation = $this->relation();
        $class    = $relation->modelClass;

        $ownerCondition = $this->ownerCondition($relation);

        Yii::$app->db->transaction(function () use ($class, $staged, $ownerCondition): void {
            $class::deleteAll($ownerCondition);

            foreach ($staged['values'] as $lang => $fields) {
                /** @var ActiveRecord $row */
                $row = new $class();
                foreach ($ownerCondition as $rowAttr => $ownerValue) {
                    $row->{$rowAttr} = $ownerValue;
                }
                $row->lang       = $lang;
                $row->is_default = $lang === $staged['default'] ? 1 : 0;
                foreach ($this->attributes as $attr) {
                    $row->{$attr} = $fields[$attr] ?? null;
                }
                if (!$row->save()) {
                    throw new RuntimeException('Failed to save localization: ' . implode(', ', $row->getFirstErrors()));
                }
            }
        });

        $owner->populateRelation($this->relation, $class::find()->where($ownerCondition)->all());
        $this->staged = null;
    }

    /**
     * Removes the owner's localization rows on hard delete. Soft-delete does not fire this event, so
     * soft-deleted owners keep their localizations (recoverable).
     *
     * @throws InvalidConfigException
     */
    public function afterDelete(): void
    {
        $relation = $this->relation();
        $class    = $relation->modelClass;
        $class::deleteAll($this->ownerCondition($relation));
    }

    /** Exact-match condition selecting the owner's localization rows, from the relation's FK link. */
    private function ownerCondition(ActiveQuery $relation): array
    {
        $condition = [];
        foreach ($relation->link as $rowAttr => $ownerAttr) {
            $condition[$rowAttr] = $this->owner->{$ownerAttr};
        }

        return $condition;
    }

    /** Structured {default, values} from the staged payload or the persisted rows. */
    private function getLocalizationData(): array
    {
        if ($this->staged !== null) {
            return $this->staged;
        }

        $default = null;
        $values  = [];
        foreach ($this->owner->{$this->relation} as $row) {
            $fields = [];
            foreach ($this->attributes as $attr) {
                $fields[$attr] = $row->{$attr};
            }
            $values[$row->lang] = $fields;
            if ((int) $row->is_default === 1) {
                $default = $row->lang;
            }
        }

        return ['default' => $default, 'values' => $values];
    }

    private function setLocalizationData(?array $data): void
    {
        $this->staged = $data;
    }

    /** Resolves a localized attribute for the current language, falling back to the default language. */
    private function resolve(string $attribute): ?string
    {
        $data    = $this->getLocalizationData();
        $values  = $data['values'] ?? [];
        $lang    = Yii::$app->language;

        if (isset($values[$lang][$attribute]) && $values[$lang][$attribute] !== null) {
            return $values[$lang][$attribute];
        }

        $default = $data['default'] ?? null;
        return $values[$default][$attribute] ?? null;
    }

    // -------------------------------------------------------------------------
    // Virtual property plumbing
    // -------------------------------------------------------------------------

    public function canGetProperty($name, $checkVars = true): bool
    {
        return $name === $this->property
            || in_array($name, $this->attributes, true)
            || parent::canGetProperty($name, $checkVars);
    }

    public function canSetProperty($name, $checkVars = true): bool
    {
        return $name === $this->property || parent::canSetProperty($name, $checkVars);
    }

    public function __get($name): mixed
    {
        if ($name === $this->property) {
            return $this->getLocalizationData();
        }
        if (in_array($name, $this->attributes, true)) {
            return $this->resolve($name);
        }
        return parent::__get($name);
    }

    public function __set($name, $value): void
    {
        if ($name === $this->property) {
            $this->setLocalizationData($value);
            return;
        }
        parent::__set($name, $value);
    }
}