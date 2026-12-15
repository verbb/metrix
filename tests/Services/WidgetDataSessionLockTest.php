<?php

declare(strict_types=1);

use craft\helpers\Session;
use craft\web\Response as WebResponse;
use craft\web\Session as WebSession;
use GuzzleHttp\Middleware;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\base\CredentialsSource;
use verbb\metrix\controllers\DashboardController;
use verbb\metrix\models\View;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;

// The dashboard fetches every widget in parallel. With PHP's file session handler, a request that
// keeps the session open holds an exclusive lock on the session file, so these tests start a real
// file session and check the lock from inside each provider call.

beforeEach(function() {
    $this->lockTransaction = Craft::$app->getDb()->beginTransaction();
    $this->lockServices = [];

    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $this->lockServices[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }

    $suffix = bin2hex(random_bytes(5));
    $source = new Umami(['name' => 'Session lock source ' . $suffix, 'handle' => 'sessionLockSource' . $suffix, 'apiKey' => 'fixture', 'websiteId' => 'session-lock-site']);
    $view = new View(['name' => 'Session lock view ' . $suffix, 'handle' => 'sessionLockView' . $suffix]);
    expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue()
        ->and(Metrix::$plugin->getViews()->saveView($view))->toBeTrue();

    $this->lockWidgetIds = [];

    foreach ([new Counter(['canonicalMetric' => 'pageviews', 'width' => 1]), new Counter(['canonicalMetric' => 'visitors', 'width' => 1])] as $widget) {
        $widget->setSource($source);
        $widget->setView($view);
        expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
        $this->lockWidgetIds[] = $widget->id;
    }

    // Reports whether the PHP session is open and whether another request could take its file lock.
    $this->lockState = function() {
        $handle = fopen($this->lockSessionFile, 'r');
        $free = flock($handle, LOCK_EX | LOCK_NB);

        if ($free) {
            flock($handle, LOCK_UN);
        }

        fclose($handle);

        return ['active' => session_status() === PHP_SESSION_ACTIVE, 'locked' => !$free];
    };

    // Widgets resolve their source through the service, so mock the instance they will use.
    $this->lockProbes = [];
    $savedSource = Metrix::$plugin->getSources()->getSourceById($source->id);
    $history = [];
    ProviderHttp::mock($savedSource, array_fill(0, 8, ['pageviews' => 12, 'visitors' => 5]), $history);
    $client = (new ReflectionProperty(CredentialsSource::class, '_client'))->getValue($savedSource);
    $client->getConfig('handler')->push(Middleware::tap(function() {
        $this->lockProbes[] = ($this->lockState)();
    }));

    // Start a real file-backed PHP session and hand it to Craft's session component, as a web request would.
    // Other tests can leave a session open, and session settings persist for the process, so restore both afterwards.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    $this->lockSessionId = session_id();
    $this->lockSessionIni = ini_get_all('session', false);
    $this->lockSessionPath = sys_get_temp_dir() . '/metrix-sessions-' . $suffix;
    mkdir($this->lockSessionPath);
    expect(ini_get('session.save_handler'))->toBe('files')
        ->and(session_start([
            'save_path' => $this->lockSessionPath,
            'use_cookies' => 0,
            'use_only_cookies' => 0,
            'use_trans_sid' => 0,
            'use_strict_mode' => 0,
            'cache_limiter' => '',
        ]))->toBeTrue();
    $this->lockSessionFile = $this->lockSessionPath . '/sess_' . session_id();
    (new ReflectionProperty(Session::class, '_session'))->setValue(null, new WebSession());

    AdminUser::login();
    CpRequestContext::activate('actions/metrix/dashboard/widget-data', 'POST');
    // The app keeps one response across tests, so start from a clean one to read this action's status.
    Craft::$app->set('response', Craft::createObject(WebResponse::class));
    Craft::$app->getRequest()->getHeaders()->set('Accept', 'application/json');
});

afterEach(function() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    foreach (['save_path', 'use_cookies', 'use_only_cookies', 'use_trans_sid', 'use_strict_mode', 'cache_limiter'] as $setting) {
        ini_set('session.' . $setting, (string)$this->lockSessionIni['session.' . $setting]);
    }

    session_id($this->lockSessionId);
    $_SESSION = [];
    Session::reset();
    array_map('unlink', glob($this->lockSessionPath . '/*') ?: []);
    rmdir($this->lockSessionPath);
    $this->lockTransaction->rollBack();

    foreach ($this->lockServices as $key => $service) {
        Metrix::$plugin->set($key, $service);
    }
});

it('confirms the probe sees the lock of an open file session', function() {
    expect(($this->lockState)())->toBe(['active' => true, 'locked' => true]);
});

it('releases the session lock before a widget-data provider call', function() {
    Craft::$app->getRequest()->setBodyParams(['id' => $this->lockWidgetIds[0], 'refresh' => '1']);
    $controller = new DashboardController('dashboard', Metrix::$plugin);
    $controller->enableCsrfValidation = false;
    $response = $controller->runAction('widget-data');

    expect($response->statusCode)->toBe(200, json_encode($response->data))
        ->and($this->lockProbes)->not->toBeEmpty()
        ->and(array_unique($this->lockProbes, SORT_REGULAR))->toBe([['active' => false, 'locked' => false]])
        ->and(session_status())->not->toBe(PHP_SESSION_ACTIVE);
});

it('releases the session lock before batch widget-data provider calls', function() {
    Craft::$app->getRequest()->setBodyParams(['ids' => $this->lockWidgetIds, 'refresh' => '1']);
    $controller = new DashboardController('dashboard', Metrix::$plugin);
    $controller->enableCsrfValidation = false;
    $response = $controller->runAction('batch-widget-data');

    expect(array_column($response->data, 'success'))->toBe([true, true], json_encode($response->data))
        ->and(count($this->lockProbes))->toBeGreaterThanOrEqual(2)
        ->and(array_unique($this->lockProbes, SORT_REGULAR))->toBe([['active' => false, 'locked' => false]])
        ->and(session_status())->not->toBe(PHP_SESSION_ACTIVE);
});
