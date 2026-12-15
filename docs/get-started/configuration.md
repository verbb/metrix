# Configuration

You can customise Metrix’s settings using a PHP configuration file. This is optional: each setting has a default, so you only need to include the values you want to change.

To override a setting, create `metrix.php` in your Craft project’s `/config` directory and return an array of setting names and values. For example, the following will set the real-time refresh interval to 20 seconds:

```php
<?php

return [
    'realtimeInterval' => 20,
];
```

All other settings keep their defaults. Add any further settings you want to change to the same array. The options below explain the available settings and their defaults. You can also manage many of these settings in the control panel under **Metrix → Settings**.

## Configuration Options

::: reference
### `pluginName`

**Type:** `string` · **Default:** `'Metrix'`

The name of the plugin as it appears in the Control Panel.
:::


::: reference
### `hasCpSection`

**Type:** `bool` · **Default:** `true`

Whether to enable Metrix in the main sidebar navigation.
:::


::: reference
### `enableCache`

**Type:** `bool` · **Default:** `true`

Whether to cache API requests.
:::


::: reference
### `cacheDuration`

**Type:** `string` · **Default:** `'PT10M'`

The cache duration for API requests as an [ISO 8601 duration string](https://www.php.net/manual/en/dateinterval.construct.php), such as `PT10M` for ten minutes or `PT1H` for one hour.
:::


::: reference
### `allowedPrivateProviderHosts`

**Type:** `array` · **Default:** `[]`

Exact hostnames which may resolve to private or otherwise non-public IP addresses for self-hosted GoatCounter, Matomo, Plausible or Umami instances. Keep this list in `config/metrix.php` so only trusted configuration operators can approve internal network destinations. Do not include a scheme, port or path.

Requests to these configurable provider URLs bypass Craft’s global `httpProxy` setting so the validated DNS answers can remain pinned to the connection.

```php
return [
    'allowedPrivateProviderHosts' => [
        'analytics.internal.example',
    ],
];
```

Publicly routable self-hosted hosts do not need to be listed. Provider URLs are otherwise limited to HTTP or HTTPS public destinations and cannot follow redirects.

A listed hostname must not resolve to the IPv6 loopback address `::1`, even when it also resolves to `127.0.0.1`. Craft’s URL validator always refuses `::1`, so connecting the Source and loading its widgets fail with “The provider URL is not a permitted remote address.” This often happens with `localhost`, which resolves to both addresses on many servers and in Docker and DDEV containers. Use a hostname that resolves to other addresses through DNS, such as the provider’s container name in Docker or DDEV, or a record in your internal DNS. Metrix checks the hostname with a DNS lookup, which doesn’t read your server’s hosts file. The provider URL needs a hostname, because an IP address such as `127.0.0.1` isn’t accepted there.
:::


::: reference
### `realtimeInterval`

**Type:** `int` · **Default:** `10`

The number of seconds between requests from Realtime widgets, from `1` to `2147483`. Values must be whole numbers within the browser timer’s supported range. Increase this interval when less frequent updates are sufficient or when you need to reduce requests to the provider.

When a request fails because the network or the provider is unavailable, or the provider is limiting requests, the widget tries again after this interval and doubles the wait after each further failure, up to five minutes. It goes back to this interval once a request succeeds. Any other error stops the widget until you refresh it or reload the page.
:::


::: reference
### `defaultWidgetConfig`

**Type:** `array` · **Default:** `[]`

Default configuration for new widgets. When empty, Metrix uses a Line widget with `inheritPeriod` set to `true` and width `1`.
:::


::: reference
### `enabledWidgetTypes`

**Type:** `array|string` · **Default:** `'*'`

Choose which chart types editors can create. Use `'*'` for all registered types, or an array of Widget class names. For example, allow counters and line charts in `config/metrix.php`:

```php
return [
    'enabledWidgetTypes' => [
        \verbb\metrix\widgets\Counter::class,
        \verbb\metrix\widgets\Line::class,
    ],
];
```

Add the setting to your existing configuration array, then open the new-widget form and check the chart-type choices.
:::


::: reference
### `enabledPeriods`

**Type:** `array` · **Default:** `[]`

Choose which date ranges appear and how they are grouped. Supply an array of groups, with Period class names inside each group. For example:

```php
return [
    'enabledPeriods' => [
        [
            \verbb\metrix\periods\Today::class,
            \verbb\metrix\periods\Yesterday::class,
        ],
        [
            \verbb\metrix\periods\Last7Days::class,
            \verbb\metrix\periods\Last30Days::class,
        ],
    ],
];
```

This puts the two individual days in one group and the longer ranges in another. It overrides `periodSettings` when non-empty. Leave it empty to use the control-panel period settings, or all registered periods when neither setting is configured. Check the dashboard date-range menu after changing it.
:::


::: reference
### `periodSettings`

**Type:** `array` · **Default:** `[]`

The period order and enabled state saved by the control panel. Use `enabledPeriods` for a shorter PHP configuration, or supply rows with exact `id` and `enabled` keys when you need the same format as the control panel:

```php
return [
    'periodSettings' => [
        ['id' => \verbb\metrix\periods\Last7Days::class, 'enabled' => true],
        ['id' => \verbb\metrix\periods\Last30Days::class, 'enabled' => true],
    ],
];
```

Unlisted periods are hidden when rows are supplied. A non-empty `enabledPeriods` value takes precedence over these rows.
:::
