# Troubleshooting

## A Source Will Not Connect

Confirm its client credentials, API token and redirect URI match the provider configuration. Save credential changes before connecting. For OAuth providers, check the application's audience, test users and requested scopes, then disconnect and reconnect the Source.

If Google Analytics disconnects after several days, check whether the external OAuth application is still in Testing. Change the provider-side publishing status when appropriate and reconnect to issue a new token.

## A Widget Shows No Data

First distinguish an empty result from an error. Confirm the selected property or site contains data for the same metric and period. Then check the widget's Source, metric, dimension and inherited View date range. A View's Craft site, path or hostname scope can legitimately exclude all rows. On a Matomo source, a **Path prefix** scope only matches with **Contains**, as the [Matomo page](docs:providers/matomo#views-scoped-to-a-path) explains.

Use **Refresh** on the widget once to bypass its cache. If the provider account also shows no matching data, changing Metrix cache settings will not help.

## Widgets Keep Loading on a Self-Hosted Provider

Metrix waits for the provider to answer before a widget can show its data, and by default neither Metrix nor Craft limits how long that wait can be. When a self-hosted GoatCounter, Matomo, Plausible or Umami instance accepts the connection but then stalls, each widget keeps loading for as long as the provider takes. Counter, Line and Bar widgets wait twice for most periods, once for the current period and once for the previous one.

While a widget waits, its request holds one of your server's PHP workers. A View with several widgets on a stalled provider can hold several workers at once, and other requests to your site queue behind them when the server runs out. PHP's `max_execution_time` doesn't end the wait, because time spent waiting on the network doesn't count towards it on Linux.

To set a limit, create `guzzle.php` in your Craft project's `/config` directory. Craft applies its options to the HTTP requests Metrix sends to providers. The values are in seconds.

```php
<?php

return [
    'connect_timeout' => 5,
    'timeout' => 30,
];
```

`connect_timeout` limits how long to wait for the provider to accept the connection, and `timeout` limits the whole request. When a request reaches the limit, the widget shows an error instead of loading, and the worker is free again. Choose a `timeout` longer than your slowest normal request, because a large Matomo site can take a while to process reports for long periods, and shorter than your web server's own request timeout. Craft applies `config/guzzle.php` to requests from Craft itself and other plugins too, unless they set their own limits, so choose values that suit those as well.

## A Metric or Widget Type Is Unavailable

Sources advertise whether they support dimensions, real-time data and analytics scope. A Realtime widget requires a Source with real-time support, while table and pie choices depend on dimensions. Plugin configuration can also restrict `enabledWidgetTypes` and periods.

## Users Cannot Manage or View Metrix

Dashboard access and nested View permissions are separate from **Sources** and **Views** management permissions. Test each user group with a non-admin account after permission changes. Controller actions enforce these permissions even when a user knows the action URL.
