<?php

declare(strict_types=1);

use craft\web\View;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\metrix\Metrix;
use verbb\metrix\services\Sources;

// Each source form links to its provider's guide on verbb.io, which publishes the pages in `docs/providers`.

it('links every source form to a guide that exists', function() {
    $request = Craft::$app->getRequest();
    $response = Craft::$app->getResponse();
    $identity = Craft::$app->getUser()->getIdentity();
    AdminUser::login();
    CpRequestContext::activate('metrix/sources/new', 'GET');
    $view = Craft::$app->getView();
    $templateMode = $view->getTemplateMode();
    $view->setTemplateMode(View::TEMPLATE_MODE_CP);
    $missing = [];
    $checked = 0;

    try {
        foreach ((new Sources())->getAllSourceTypes() as $type) {
            // Leave out any source types the site adds.
            if (!str_starts_with($type, 'verbb\\metrix\\sources\\')) {
                continue;
            }

            $html = (new $type(['name' => 'Guide link', 'handle' => 'guideLink']))->getSettingsHtml();
            preg_match('~/metrix/docs/providers/([^"#?/]+)~', $html, $match);
            $guide = $match[1] ?? '';
            $checked++;

            if (!$guide || !is_file(dirname(Metrix::$plugin->getBasePath()) . "/docs/providers/$guide.md")) {
                $missing[$type] = $guide;
            }
        }
    } finally {
        $view->setTemplateMode($templateMode);
        Craft::$app->getUser()->setIdentity($identity);
        Craft::$app->set('request', $request);
        Craft::$app->set('response', $response);
    }

    expect($missing)->toBe([])
        ->and($checked)->toBe(10);
});
