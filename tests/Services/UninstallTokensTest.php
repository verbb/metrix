<?php

declare(strict_types=1);

use verbb\auth\Auth;
use verbb\auth\events\TokenEvent;
use verbb\auth\models\Token;
use verbb\auth\services\Tokens;
use verbb\metrix\Metrix;
use verbb\metrix\migrations\Install;
use verbb\metrix\sources\GoogleAnalytics;

use craft\db\Query;

use yii\base\Event;

beforeEach(function() {
    $this->uninstallDb = Craft::$app->getDb();
    $this->uninstallPrefix = $this->uninstallDb->tablePrefix;
    $this->uninstallTransaction = $this->uninstallDb->beginTransaction();
    $this->uninstallSources = Metrix::$plugin->getSources();
    $this->uninstallMemo = new ReflectionProperty($this->uninstallSources, '_sources');

    // MySQL commits DDL implicitly, so the tables can't really be dropped here. Once the stubbed drop has run, Metrix's
    // token listener instead sees a table prefix with no tables behind it, which is what it would find after a real drop.
    $this->uninstallMigration = new class() extends Install {
        public bool $tablesDropped = false;

        public function dropProjectConfig(): void
        {
        }

        public function dropForeignKeys(): void
        {
        }

        public function dropTables(): void
        {
            $this->tablesDropped = true;
        }
    };
    $this->uninstallMigration->compact = true;

    $db = $this->uninstallDb;
    $prefix = $this->uninstallPrefix;
    $migration = $this->uninstallMigration;
    $memo = $this->uninstallMemo;
    $sources = $this->uninstallSources;

    $this->uninstallHideTables = function(TokenEvent $event) use ($db, $migration, $memo, $sources) {
        if ($migration->tablesDropped) {
            $db->tablePrefix = 'uninstalled_';
            $memo->setValue($sources, null);
        }
    };
    $this->uninstallRestoreTables = function(TokenEvent $event) use ($db, $prefix) {
        $db->tablePrefix = $prefix;
    };

    Event::on(Tokens::class, Tokens::EVENT_AFTER_DELETE_TOKEN, $this->uninstallHideTables, null, false);
    Event::on(Tokens::class, Tokens::EVENT_AFTER_DELETE_TOKEN, $this->uninstallRestoreTables);
});

afterEach(function() {
    $this->uninstallDb->tablePrefix = $this->uninstallPrefix;
    Event::off(Tokens::class, Tokens::EVENT_AFTER_DELETE_TOKEN, $this->uninstallHideTables);
    Event::off(Tokens::class, Tokens::EVENT_AFTER_DELETE_TOKEN, $this->uninstallRestoreTables);
    $this->uninstallTransaction->rollBack();
    $this->uninstallMemo->setValue($this->uninstallSources, null);
});

// Stored the way the OAuth callback stores it, without contacting the provider.
function uninstallTokensStore(string $reference): void
{
    Auth::getInstance()->getTokens()->upsertToken(new Token([
        'ownerHandle' => 'metrix',
        'providerType' => GoogleAnalytics::class,
        'tokenType' => Token::TOKEN_TYPE_OAUTH2,
        'reference' => $reference,
        'accessToken' => 'uninstall-access-' . $reference,
        'refreshToken' => 'uninstall-refresh-' . $reference,
        'expires' => (string)(time() + 3600),
    ]));
}

function uninstallTokensCount(): int
{
    return (int)(new Query())->from('{{%auth_oauth_tokens}}')->where(['ownerHandle' => 'metrix'])->count();
}

it('deletes connected OAuth tokens on uninstall before the plugin tables are dropped', function() {
    uninstallTokensStore('987654');
    $this->uninstallMemo->setValue($this->uninstallSources, null);

    expect($this->uninstallMigration->safeDown())->toBeTrue()
        ->and($this->uninstallMigration->tablesDropped)->toBeTrue()
        ->and(uninstallTokensCount())->toBe(0);
});

it('finishes an uninstall retried after an earlier one dropped the tables but kept tokens', function() {
    // A failed uninstall on MySQL commits the table drops and the first token delete, then keeps the plugin installed.
    uninstallTokensStore('987654');
    uninstallTokensStore('987655');
    $this->uninstallMemo->setValue($this->uninstallSources, null);
    $this->uninstallMigration->tablesDropped = true;

    expect($this->uninstallMigration->safeDown())->toBeTrue()
        ->and(uninstallTokensCount())->toBe(0);
});
