<?php

declare(strict_types=1);

use Tests\Support\CpRequestContext;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\AuthController;
use yii\web\BadRequestHttpException;

// With `SameSite=Strict` cookies, the browser leaves the login session out of the provider's redirect back to Metrix.
beforeEach(function() {
    $this->strictSameSite = Craft::$app->getConfig()->getGeneral()->sameSiteCookieValue;
    $this->strictGet = $_GET;
    Craft::$app->set('response', Craft::createObject(\craft\web\Response::class));

    // The connection doesn't exist, so the callback can't get as far as a token request.
    $this->strictCallback = function(?string $sameSite, array $params = [], string $from = 'cross-site'): ?\yii\web\Response {
        Craft::$app->getConfig()->getGeneral()->sameSiteCookieValue = $sameSite;
        $_GET = ['state' => 'strict-state', 'code' => 'test', ...$params];
        CpRequestContext::activate('metrix/auth/callback?' . http_build_query($_GET), 'GET', false);
        Craft::$app->getRequest()->setQueryParams($_GET);
        Craft::$app->getRequest()->getHeaders()->set('Sec-Fetch-Site', $from);

        return (new AuthController('auth', Metrix::$plugin))->actionCallback();
    };
});

afterEach(function() {
    Craft::$app->getConfig()->getGeneral()->sameSiteCookieValue = $this->strictSameSite;
    $_GET = $this->strictGet;
});

it('reloads the callback from this site when cookies are Strict', function() {
    $response = ($this->strictCallback)('Strict');

    expect($response?->content)->toContain('http-equiv="refresh"')
        ->and($response->content)->toContain('state=strict-state')
        ->and($response->content)->toContain('code=test');
});

it('still checks the connection on the reloaded request and with other cookie settings', function(?string $sameSite, array $params, string $from) {
    expect(fn() => ($this->strictCallback)($sameSite, $params, $from))->toThrow(BadRequestHttpException::class, 'OAuth transaction');
})->with([
    'Strict, reloaded' => ['Strict', [\verbb\auth\services\OAuthTransactions::SAME_SITE_PARAM => '1'], 'same-origin'],
    'Strict, from this site' => ['Strict', [], 'same-origin'],
    'Lax' => ['Lax', [], 'cross-site'],
    'not set' => [null, [], 'cross-site'],
]);
