<?php

namespace tuzelko\yii\localization\tests;

use PHPUnit\Framework\TestCase;
use tuzelko\yii\localization\LocalizationValidator;
use tuzelko\yii\localization\tests\fixtures\ArticleForm;
use tuzelko\yii\localization\tests\fixtures\ArticleLocalization;
use tuzelko\yii\localization\tests\fixtures\OptionalLocalizationForm;
use yii\base\DynamicModel;
use yii\base\InvalidConfigException;

class LocalizationValidatorTest extends TestCase
{
    public function testValidPayloadPasses(): void
    {
        $form = new ArticleForm();
        $form->localization = [
            'default' => 'en',
            'values'  => ['en' => ['title' => 'Hello', 'description' => 'World']],
        ];

        self::assertTrue($form->validate());
    }

    public function testInvalidPayloadAddsError(): void
    {
        $form = new ArticleForm();
        $form->localization = [
            'default' => 'en',
            'values'  => ['en' => ['title' => '']], // required title missing
        ];

        self::assertFalse($form->validate());
        self::assertArrayHasKey('localization', $form->getErrors());
    }

    public function testMissingModelThrows(): void
    {
        $this->expectException(InvalidConfigException::class);
        new LocalizationValidator();
    }

    public function testModelWithoutBehaviorThrows(): void
    {
        $validator = new LocalizationValidator(['model' => new ArticleLocalization()]);
        $model     = new DynamicModel(['localization' => ['default' => 'en', 'values' => ['en' => ['title' => 't']]]]);

        $this->expectException(InvalidConfigException::class);
        $validator->validateAttribute($model, 'localization');
    }

    public function testAccumulatesErrorsAcrossLanguages(): void
    {
        $form = new ArticleForm();
        $form->localization = [
            'default' => 'en',
            'values'  => [
                'en' => ['title' => ''],
                'ru' => ['title' => ''],
            ],
        ];

        self::assertFalse($form->validate());
        self::assertGreaterThanOrEqual(2, count($form->getErrors('localization')));
    }

    public function testSkipsEmptyValue(): void
    {
        $form = new OptionalLocalizationForm();

        // No `required` rule here, and the validator skips empty values — so both pass.
        $form->localization = null;
        self::assertTrue($form->validate());

        $form->localization = '';
        self::assertTrue($form->validate());
    }
}