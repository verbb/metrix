# View

A View groups dashboard Widgets and can apply an analytics scope to their requests. Obtain a View from Metrix's Views service when integration code needs to inspect or change that scope:

```php
use verbb\metrix\Metrix;

$views = Metrix::$plugin->getViews();
$view = $views->getViewByHandle('mainDashboard');

if (!$view) {
    throw new \RuntimeException('The mainDashboard Metrix View does not exist.');
}
```

<span id="attributes"></span>

## Properties

::: reference
### `id`

**Type:** `int|null`

The unique identifier for the view, or `null` before it’s saved.
:::

::: reference
### `name`

**Type:** `string|null`

The name of the view.
:::

::: reference
### `handle`

**Type:** `string|null`

The handle of the view.
:::

## Analytics Scope

Views can optionally scope every widget fetch to a Craft site, path prefix, or hostname. That is stored under `settings.analyticsScope` and applied by providers that support it (Google Analytics, Plausible path filters, Matomo segments).

When a Craft site is selected, Metrix derives the filter from the site’s base URL. A site on a different host than the primary site gets a hostname filter, and a site whose base URL has a path gets a path-prefix filter. A site can have both. The primary site gets a hostname filter when it’s at the root of its host and every other site is on a different host. When the primary site has no URL, the other sites get a hostname filter when they’re on more than one host. When the primary site is `https://example.com/`, a site at `https://example.ch/fr/` filters by the hostname `example.ch` and the path `/fr`, while `https://example.com/fr/` filters by the path. In Matomo, the path filter always includes the site’s hostname. Plausible only applies the path.

A path prefix set with `AnalyticsScope::MODE_PATH` has no hostname. Matomo stores each page address with its hostname, so it only matches a path prefix with `AnalyticsScope::MATCH_CONTAINS`. With `MATCH_BEGINS_WITH`, the default, or `MATCH_EXACT`, Matomo widgets in the View show no data.

For separate analytics properties or domains, continue to use separate Sources. View scope is for one property covering multiple Craft sites.

## Methods

::: reference
### `getAnalyticsScope()`

**Returns:** `verbb\metrix\models\AnalyticsScope`

Returns the resolved `AnalyticsScope` model for the view.
:::

::: reference
### `setAnalyticsScope()`

**Returns:** `void`

**Arguments:** `AnalyticsScope|array|null $scope`

Stores an analytics scope in `settings`. Pass `null` to clear it.
:::

The following example restricts the View to analytics paths beginning with `/shop`:

```php
use verbb\metrix\models\AnalyticsScope;

$view->setAnalyticsScope([
    'mode' => AnalyticsScope::MODE_PATH,
    'pathPrefix' => '/shop',
]);

$views->saveView($view);
```

For a View that uses a Matomo source, add `'match' => AnalyticsScope::MATCH_CONTAINS` to the array, or use a Craft site scope, because Matomo can’t match a path prefix from the start of the address.
