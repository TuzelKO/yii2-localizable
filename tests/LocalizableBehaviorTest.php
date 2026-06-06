<?php

namespace tuzelko\yii\localization\tests;

use PHPUnit\Framework\TestCase;
use tuzelko\yii\localization\tests\fixtures\Article;
use tuzelko\yii\localization\tests\fixtures\ArticleLocalization;
use tuzelko\yii\localization\tests\fixtures\BadRelationArticle;
use tuzelko\yii\localization\tests\fixtures\CustomArticle;
use yii\base\InvalidConfigException;
use yii\base\UnknownPropertyException;
use Yii;

class LocalizableBehaviorTest extends TestCase
{
    protected function setUp(): void
    {
        ArticleLocalization::deleteAll();
        Article::deleteAll();
        Yii::$app->language = 'en';
    }

    private function newArticle(): Article
    {
        $article = new Article();
        $article->localization = [
            'default' => 'en',
            'values'  => [
                'en' => ['title' => 'Hello', 'description' => 'World'],
                'ru' => ['title' => 'Привет', 'description' => 'Мир'],
            ],
        ];

        return $article;
    }

    public function testSaveCreatesRowsWithDefaultFlag(): void
    {
        $article = $this->newArticle();
        self::assertTrue($article->save());

        $rows = ArticleLocalization::find()->where(['article_id' => $article->id])->all();
        self::assertCount(2, $rows);

        $default = ArticleLocalization::findOne(['article_id' => $article->id, 'is_default' => 1]);
        self::assertSame('en', $default->lang);
    }

    public function testResolveUsesCurrentLanguage(): void
    {
        $article = $this->newArticle();
        $article->save();

        Yii::$app->language = 'ru';
        $reloaded = Article::findOne($article->id);

        self::assertSame('Привет', $reloaded->title);
        self::assertSame('Мир', $reloaded->description);
    }

    public function testResolveFallsBackToDefaultLanguage(): void
    {
        $article = $this->newArticle();
        $article->save();

        Yii::$app->language = 'de'; // not provided
        $reloaded = Article::findOne($article->id);

        self::assertSame('Hello', $reloaded->title);
    }

    public function testLocalizationVirtualReturnsStructure(): void
    {
        $article = $this->newArticle();
        $article->save();

        $reloaded = Article::findOne($article->id);
        $data     = $reloaded->localization;

        self::assertSame('en', $data['default']);
        self::assertSame('Привет', $data['values']['ru']['title']);
    }

    public function testUpdateReplacesRows(): void
    {
        $article = $this->newArticle();
        $article->save();

        $article->localization = [
            'default' => 'ru',
            'values'  => [
                'ru' => ['title' => 'Обновлено', 'description' => null],
            ],
        ];
        self::assertTrue($article->save());

        $rows = ArticleLocalization::find()->where(['article_id' => $article->id])->all();
        self::assertCount(1, $rows);
        self::assertSame('ru', $rows[0]->lang);
        self::assertSame(1, (int) $rows[0]->is_default);
    }

    public function testNewRecordWithoutLocalizationsFailsValidation(): void
    {
        $article = new Article();

        self::assertFalse($article->validate());
        self::assertArrayHasKey('localizations', $article->getErrors());
    }

    public function testAfterDeleteRemovesRows(): void
    {
        $article = $this->newArticle();
        $article->save();

        $article->delete();

        self::assertSame(0, (int) ArticleLocalization::find()->where(['article_id' => $article->id])->count());
    }

    public function testUnknownAttributeFailsValidation(): void
    {
        $article = new Article();
        $article->localization = [
            'default' => 'en',
            'values'  => ['en' => ['title' => 'Hi', 'unknown' => 'x']],
        ];

        self::assertFalse($article->validate());
        self::assertArrayHasKey('localizations', $article->getErrors());
    }

    public function testDefaultNotInValuesFailsValidation(): void
    {
        $article = new Article();
        $article->localization = [
            'default' => 'fr',
            'values'  => ['en' => ['title' => 'Hi']],
        ];

        self::assertFalse($article->validate());
    }

    public function testEmptyValuesFailsValidation(): void
    {
        $article = new Article();
        $article->localization = ['default' => 'en', 'values' => []];

        self::assertFalse($article->validate());
    }

    public function testRowFieldRulesAreEnforced(): void
    {
        $article = new Article();
        $article->localization = [
            'default' => 'en',
            'values'  => ['en' => ['title' => '']], // title is required on the row
        ];

        self::assertFalse($article->validate());
    }

    public function testReadsFromStagedBeforeSave(): void
    {
        $article = new Article();
        $article->localization = [
            'default' => 'en',
            'values'  => ['en' => ['title' => 'Draft', 'description' => 'x']],
        ];

        self::assertSame('Draft', $article->title);                 // resolved from staged
        self::assertSame('en', $article->localization['default']);  // getter returns staged
    }

    public function testAssigningNullClearsStaged(): void
    {
        $article = new Article();
        $article->localization = ['default' => 'en', 'values' => ['en' => ['title' => 'x']]];
        $article->localization = null;

        self::assertFalse($article->validate());
        self::assertArrayHasKey('localizations', $article->getErrors());
    }

    public function testResolveFallsBackPerAttribute(): void
    {
        $article = new Article();
        $article->localization = [
            'default' => 'en',
            'values'  => [
                'en' => ['title' => 'Hello', 'description' => 'World'],
                'ru' => ['title' => 'Привет', 'description' => null], // missing in ru
            ],
        ];
        $article->save();

        Yii::$app->language = 'ru';
        $reloaded = Article::findOne($article->id);

        self::assertSame('Привет', $reloaded->title);
        self::assertSame('World', $reloaded->description); // per-attribute fallback to default
    }

    public function testChangingDefaultMovesFlag(): void
    {
        $article = $this->newArticle(); // default en
        $article->save();

        $article->localization = [
            'default' => 'ru',
            'values'  => [
                'en' => ['title' => 'Hello'],
                'ru' => ['title' => 'Привет'],
            ],
        ];
        $article->save();

        $default = ArticleLocalization::findOne(['article_id' => $article->id, 'is_default' => 1]);
        self::assertSame('ru', $default->lang);
        self::assertSame(1, (int) ArticleLocalization::find()
            ->where(['article_id' => $article->id, 'is_default' => 1])->count());
    }

    public function testUntouchedUpdateKeepsRows(): void
    {
        $article = $this->newArticle();
        $article->save();

        $idsBefore = ArticleLocalization::find()
            ->select('id')->where(['article_id' => $article->id])->column();

        // Save again without touching localization — the rows must not be rebuilt.
        $article->save(false);

        $idsAfter = ArticleLocalization::find()
            ->select('id')->where(['article_id' => $article->id])->column();

        self::assertSame($idsBefore, $idsAfter);
    }

    public function testResolveReturnsNullWhenNoRows(): void
    {
        Yii::$app->db->createCommand('INSERT INTO article DEFAULT VALUES')->execute();
        $id = (int) Yii::$app->db->getLastInsertID();

        $article = Article::findOne($id);

        self::assertNull($article->title);
        self::assertSame(['default' => null, 'values' => []], $article->localization);
    }

    public function testNonPlainRelationIsRejected(): void
    {
        $article = new BadRelationArticle();
        $article->localization = ['default' => 'en', 'values' => ['en' => ['title' => 'x']]];

        $this->expectException(InvalidConfigException::class);
        $article->validate();
    }

    public function testRelationPropertyAndAttributesAreConfigurable(): void
    {
        $article = new CustomArticle();
        $article->i18n = [
            'default' => 'en',
            'values'  => [
                'en' => ['title' => 'Hello'],
                'ru' => ['title' => 'Привет'],
            ],
        ];
        self::assertTrue($article->save());

        Yii::$app->language = 'ru';
        $reloaded = CustomArticle::findOne($article->id);

        self::assertSame('Привет', $reloaded->title);
        self::assertSame('en', $reloaded->i18n['default']);

        self::assertTrue($reloaded->canGetProperty('i18n'));
        self::assertFalse($reloaded->canGetProperty('localization')); // default name is not active
    }

    public function testVirtualPropertyPlumbing(): void
    {
        $article = new Article();

        self::assertTrue($article->canGetProperty('title'));
        self::assertTrue($article->canGetProperty('localization'));
        self::assertTrue($article->canSetProperty('localization'));
        self::assertFalse($article->canSetProperty('title')); // localized attrs are read-only virtuals
    }

    public function testUnknownPropertyDelegatesToParent(): void
    {
        $article = new Article();

        $this->expectException(UnknownPropertyException::class);
        /** @noinspection PhpExpressionResultUnusedInspection */
        $article->nonexistent;
    }

    public function testNonDefaultRowsStoreZeroNotNull(): void
    {
        $article = $this->newArticle(); // en is default, ru is not
        $article->save();

        $value = Yii::$app->db->createCommand(
            'SELECT is_default FROM article_localization WHERE article_id = :id AND lang = :lang',
            [':id' => $article->id, ':lang' => 'ru']
        )->queryScalar();

        self::assertNotNull($value);            // not NULL — stays usable in a UNIQUE index
        self::assertSame(0, (int) $value);
    }

    public function testUpdateLeavesOtherOwnersRowsIntact(): void
    {
        $other = $this->newArticle();
        $other->save();

        $article = $this->newArticle();
        $article->save();

        // Rebuild this owner's rows; the other owner's rows must survive untouched.
        $article->localization = [
            'default' => 'ru',
            'values'  => ['ru' => ['title' => 'Обновлено']],
        ];
        $article->save();

        self::assertSame(2, (int) ArticleLocalization::find()
            ->where(['article_id' => $other->id])->count());
    }

    public function testDeleteLeavesOtherOwnersRowsIntact(): void
    {
        $other = $this->newArticle();
        $other->save();

        $article = $this->newArticle();
        $article->save();

        $article->delete();

        self::assertSame(2, (int) ArticleLocalization::find()
            ->where(['article_id' => $other->id])->count());
        self::assertSame(0, (int) ArticleLocalization::find()
            ->where(['article_id' => $article->id])->count());
    }
}