<?php

namespace tuzelko\yii\localization\tests;

use PHPUnit\Framework\TestCase;
use tuzelko\yii\localization\LocalizableBehavior;
use tuzelko\yii\localization\tests\fixtures\ArticleLocalization;

/**
 * Targets the static {@see LocalizableBehavior::validateData()} structural branches directly, so each
 * rejection path is covered without going through a full model save.
 */
class LocalizationDataTest extends TestCase
{
    private function validate(mixed $data): array
    {
        return LocalizableBehavior::validateData($data, ArticleLocalization::class, ['title', 'description']);
    }

    public function testNonArrayIsRejected(): void
    {
        self::assertNotEmpty($this->validate('nope'));
        self::assertNotEmpty($this->validate(null));
        self::assertNotEmpty($this->validate(42));
    }

    public function testEmptyValuesIsRejected(): void
    {
        self::assertNotEmpty($this->validate(['default' => 'en', 'values' => []]));
    }

    public function testValuesNotArrayIsRejected(): void
    {
        self::assertNotEmpty($this->validate(['default' => 'en', 'values' => 'x']));
    }

    public function testMissingDefaultIsRejected(): void
    {
        self::assertNotEmpty($this->validate(['values' => ['en' => ['title' => 'x']]]));
    }

    public function testDefaultNotInValuesIsRejected(): void
    {
        self::assertNotEmpty($this->validate(['default' => 'fr', 'values' => ['en' => ['title' => 'x']]]));
    }

    public function testEmptyStringDefaultIsRejected(): void
    {
        self::assertNotEmpty($this->validate(['default' => '', 'values' => ['en' => ['title' => 'x']]]));
    }

    public function testNumericLanguageKeyIsRejected(): void
    {
        // PHP coerces the '0' array key to int 0, which is not a valid language code.
        self::assertNotEmpty($this->validate(['default' => '0', 'values' => ['0' => ['title' => 'x']]]));
    }

    public function testFieldsNotArrayIsRejected(): void
    {
        self::assertNotEmpty($this->validate(['default' => 'en', 'values' => ['en' => 'x']]));
    }

    public function testUnknownAttributeIsRejected(): void
    {
        self::assertNotEmpty($this->validate(['default' => 'en', 'values' => ['en' => ['bad' => 'x']]]));
    }

    public function testFieldRuleErrorsArePrefixedWithLanguage(): void
    {
        $errors = $this->validate(['default' => 'en', 'values' => ['en' => ['title' => '']]]);

        self::assertNotEmpty($errors);
        self::assertStringStartsWith('en: ', $errors[0]);
    }

    public function testValidPayloadReturnsNoErrors(): void
    {
        $errors = $this->validate([
            'default' => 'en',
            'values'  => [
                'en' => ['title' => 'Hello', 'description' => 'World'],
                'ru' => ['title' => 'Привет', 'description' => 'Мир'],
            ],
        ]);

        self::assertSame([], $errors);
    }
}