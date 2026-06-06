<?php

namespace tuzelko\yii\localization\tests;

use PHPUnit\Framework\TestCase;
use Yii;

/**
 * Covers the bundled translations and their auto-registration via {@see \tuzelko\yii\localization\Bootstrap}.
 */
class MessagesTest extends TestCase
{
    protected function tearDown(): void
    {
        Yii::$app->language = 'en';
    }

    public function testCategoryRegisteredByBootstrap(): void
    {
        self::assertArrayHasKey('localization', Yii::$app->i18n->translations);
    }

    public function testTranslatesToRussian(): void
    {
        Yii::$app->language = 'ru';

        self::assertSame(
            'Требуется хотя бы одна локализация.',
            Yii::t('localization', 'At least one localization is required.')
        );
    }

    public function testTranslatesToGerman(): void
    {
        Yii::$app->language = 'de';

        self::assertSame(
            'Mindestens eine Lokalisierung ist erforderlich.',
            Yii::t('localization', 'At least one localization is required.')
        );
    }

    public function testPlaceholderIsSubstituted(): void
    {
        self::assertSame(
            'Неизвестный локализуемый атрибут «foo».',
            Yii::t('localization', 'Unknown localized attribute "{attr}".', ['attr' => 'foo'], 'ru')
        );
    }

    public function testFallsBackToSourceForUnknownLanguage(): void
    {
        Yii::$app->language = 'xx'; // no such translation

        self::assertSame(
            'At least one localization is required.',
            Yii::t('localization', 'At least one localization is required.')
        );
    }
}