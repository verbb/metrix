# Changelog

## Unreleased

### Fixed
- Fixed code that’s deprecated in PHP 8.4 and later.

## 2.5.0 - 2026-12-28

### Changed
- Users who aren’t admins can no longer rename a source to a handle that has credentials in `config/metrix.php`, unless the source’s URL is set there too.
- Updated the minimum Auth requirement to `2.2.1`.
- Updated Plugin Kit to 2.6.2 and the frontend build toolchain to Vite 8.4.6.

### Fixed
- Fixed a high-severity vulnerability that could be exploited by users with permission to manage sources.
- Fixed two moderate-severity vulnerabilities that could be exploited by users with permission to manage sources.
- Fixed a low-severity information disclosure vulnerability that could be exploited by users with permission to manage sources.
- Fixed a low-severity vulnerability that could be exploited by users with permission to manage source credentials.
- Fixed a low-severity information disclosure vulnerability that could be exploited by users with permission to manage source credentials.
- Fixed presets being removed from other environments after upgrading from Craft 4, or after rebuilding project config on Metrix 2.0.9 or earlier. Updating now puts those presets back in project config, and deploying it restores them.
- Fixed saving the Widgets settings page turning off custom widget types and periods whose plugin or module isn’t available, which kept their widgets hidden after it came back.
- Fixed custom widgets being lost for good if they were saved while the module or plugin that adds them wasn’t available.
- Fixed Views scoped to a Craft site including other domains’ traffic when the primary site has no URL. Figures on these Views may drop.
- Fixed Umami Line and Bar widgets showing figures on the wrong day or hour with Umami 3.4.0 and later when Craft’s time zone isn’t UTC, such as today always showing zero for time zones behind UTC.
- Fixed Umami Line and Bar widgets for Visits or Sessions charting unique visitors instead. They now show a message that Umami can’t chart visits over time, so choose Unique Visitors to keep the same line.
- Fixed Umami Table and Pie widgets showing 0 on every row for bounce rate, bounces or average visit duration by page, entry page or referrer with Umami 3.3.1 and later, which doesn’t report them. They now explain which metrics Umami reports for that dimension.
- Fixed Umami Line and Bar widgets showing a whole day’s or month’s figure on a single point when a custom period is too long for Umami to chart by hour or by day. They now show a message to choose a shorter period or a longer interval.
- Fixed Umami sources connecting with a Website ID that doesn’t exist when using an Umami admin account, and their widgets then showing zero. **Connect** now says Umami doesn’t have a website with that ID.
- Fixed Matomo Unique Visitors counters failing for Today, Yesterday, Last Week and Last Month.
- Fixed Matomo Line and Bar widgets grouped by month counting days outside the period, such as the rest of the month in Year to Date’s comparison line.
- Fixed Matomo widgets showing no data in a View scoped to a hostname or Craft site on an international domain, such as `münchen.example`.
- Fixed Matomo City tables and pies showing only the smaller figure when Matomo lists the same city twice.
- Fixed GoatCounter Line and Bar widgets grouped by month showing zero for every month with self-hosted GoatCounter 2.7.0.
- Fixed GoatCounter Table and Pie widgets by Screen Size showing a single row with no label instead of a row for each size.
- Fixed GoatCounter Referrer tables and pies showing only the smaller figure when a tagged link has the same name as a referrer.
- Fixed GoatCounter tables and pies by Page running out of memory over long periods with a high row limit.
- Fixed the provider guide link on GoatCounter sources going to a page that doesn’t exist.
- Fixed Pirsch Line and Bar widgets for average visit duration showing every hour as zero for Today and Yesterday. They now show a message that Pirsch doesn’t report it by hour.
- Fixed Pirsch Line and Bar widgets showing zeros for the second day of a custom hourly period that covers more than one date, such as the last 24 hours. These charts can cover up to seven days.
- Fixed Cloudflare Counter, Line and Bar widgets failing for Last 12 Months and Year to Date when the previous period is older than Cloudflare keeps. They now show the current period without a comparison.
- Fixed Google Analytics widgets failing when `config/guzzle.php` has a `curl` array.
- Fixed Google Analytics widgets only asking to reconnect on the first load after a connection expired, and not asking at all when the message is translated.
- Fixed Google Analytics widgets failing with custom periods that have no date range, such as one that extends All Time.
- Fixed the previous-period line on Google Analytics Line widgets for Today breaking into separate pieces after the current hour.
- Fixed Google Analytics chart values being returned as text instead of numbers by `metrix_query` with `"series": true`.
- Fixed Mixpanel sources only offering a project’s 255 most common events as metrics.
- Fixed Mixpanel widgets losing their name and showing as “Widget” when their event hasn’t happened in the last 31 days.
- Fixed new Simple Analytics sources starting on the time zone of the person creating them instead of the site’s.
- Fixed Fathom requests not asking for JSON, so errors could show as a page of HTML instead of the reason.
- Fixed widgets showing another metric’s number, zero or an error when their Common metric isn’t supported by the source, such as after changing a source’s provider. They now say the metric isn’t available.
- Fixed Line and Bar widgets for Today showing zero for hours that haven’t happened yet with GoatCounter sources, and for the hours since their data was last fetched when it came from the cache.
- Fixed Counter widgets showing a rise as a fall, and a fall as a rise, when the previous period’s total was negative, such as Google Analytics revenue after refunds. The Counter now shows “-” instead, and MCP returns `null` for the change.
- Fixed Bar widget tooltips showing 0 for dates that haven’t happened yet.
- Fixed Table and Pie widgets showing long decimals, such as “36.739999999999995”, for revenue and averages, and every digit of values of a trillion or more, which also showed on chart axes.
- Fixed metric and dimension names not using a site’s translations for Fathom, GoatCounter, Matomo, Pirsch, Plausible, Simple Analytics and Umami.
- Fixed preset widgets that were changed from a Table or Pie to a Counter, Line or Bar before 2.4.0 still showing the old dimension in their title.
- Fixed custom widgets that return `false` from `supportsCache()` still caching the previous period, which made their change from the previous period drift.
- Fixed Realtime widgets stopping until the widget is refreshed when another widget was already waiting on a slow provider for the same data.
- Fixed Umami and Plausible Realtime widgets stopping until the widget is refreshed when the provider’s address couldn’t be looked up. The error now says so, for Matomo and GoatCounter sources as well, instead of saying the provider URL isn’t permitted.
- Fixed Metrix’s MCP tools returning zeros or another metric’s numbers when a GoatCounter, Pirsch, Simple Analytics or Umami source is asked for a metric or dimension it doesn’t have. They now return an error.
- Fixed Metrix’s MCP tools refusing a source’s own metric or dimension when it shares a name with a common one the source doesn’t support.
- Fixed `craft mcp/serve` sessions answering from old sources, views and widgets, and setting a reconnected source back to Disconnected.
- Fixed self-hosted Plausible, GoatCounter, Matomo and Umami sources showing as connected with no traffic when their URL redirects. They now show an error with the address to use.
- Fixed a source switching to another site, zone, account or property when it was saved after its own was no longer available from the provider.
- Fixed the Connect, Disconnect and refresh buttons acting on another source after a source couldn’t be saved because its handle was already taken.
- Fixed refreshing a source’s site or zone list failing when its API key is set in `config/metrix.php`.
- Fixed refreshing a source’s site, zone, account or property list showing “A server error occurred.” instead of the provider’s reason.
- Fixed a PHP error when connecting a Matomo source that has no API URL.
- Fixed source settings not showing a warning when they’re overridden in `config/metrix.php`.
- Fixed new sources saying their credentials are already configured, and not saying why they can’t be enabled, for users who can’t manage source credentials.
- Fixed the login screen appearing after connecting a source when `sameSiteCookieValue` is set to `Strict`, except on sites that use `headlessMode` or an empty `cpTrigger`.
- Fixed the dashboard saying to add a source when every source is turned off or not fully set up.
- Fixed open dashboards showing the wrong title or crashing when a widget is edited elsewhere.
- Fixed dashboard widgets showing old figures under new settings when resized after being edited elsewhere, or after a new date range failed to load.
- Fixed the dashboard crashing when a widget’s chart type is changed while its data is still loading, and for an empty view with a handle such as `map`.
- Fixed an error showing over an empty dashboard when double-clicking a preset.
- Fixed dashboard widgets shrinking to one column while a new column size is being saved.
- Fixed the date range picker in a widget’s header being blank when the widget’s period has been turned off in **Enabled Periods**.
- Fixed Table widgets with long names running over the widget below and covering their page buttons on small screens.
- Fixed the last rows of Layout settings, and the Save and Cancel buttons in the widget settings dialog, being out of reach in a short browser window.
- Fixed the widget settings dialog closing, and losing unsaved changes, when clicking outside an open dropdown in it.
- Fixed keyboard focus moving to the width picker after reordering a widget in the dashboard’s layout settings and the preset editor.
- Fixed Counter widgets showing the plus or minus sign of a change at the wrong end for users with a right-to-left control panel language.
- Fixed some dashboard and preset editor text, such as “Refresh” and “Date range”, staying in English when a project translates it.
- Fixed the preset editor opening an empty dialog for a widget whose type is turned off.
- Fixed the preset editor not saying that a preset couldn’t be saved when saving from the Widgets tab.
- Fixed the save shortcut saving the preset and losing unsaved widget settings when a widget dialog is open in the preset editor.
- Fixed saving a preset erasing a widget’s custom period when the module or plugin that adds the period isn’t available.
- Fixed deleting or reordering a preset that isn’t in project config. Deleting one reported success without removing it, and reordering failed with an error.
- Fixed new widgets starting as a Bar chart with no width, and the Widgets settings page failing to open in dev mode, when `defaultWidgetConfig` is empty or only partly set in `config/metrix.php`.
- Fixed the Widgets settings page showing **Inherit Dashboard Period** as on for a default period saved before Metrix 2.1, while new widgets kept using that period.
- Fixed Mixpanel and Google Analytics metric lists being cached when Enable Cache is off, and an empty Mixpanel list being cached for a day.
- Fixed dashboards still asking Mixpanel and Google Analytics for metric names when their source is disabled.

## 2.4.0 - 2026-12-19

### Changed
- Plausible and Fathom Table and Pie widgets now only request the rows they show, instead of every row for the period.
- New Simple Analytics sources now start with Craft’s time zone instead of UTC, so their daily totals and hourly charts line up with the dashboard’s periods. Existing sources keep their current time zone, so if your site isn’t on UTC, check the Timezone setting on your Simple Analytics sources.
- Realtime widgets now keep trying after a dropped connection or a provider outage, waiting longer between attempts, instead of stopping until the widget is refreshed.
- The **Path prefix** instructions on Views now explain that Matomo sources only match a path prefix with **Contains**.
- Users without the “Manage source credentials and connections” permission can no longer rename a source to a handle that has settings in `config/metrix.php`.
- Updating now adds Auth’s new index to its token table, so finding a connected account’s token stays fast on sites with many stored tokens.
- Update the minimum Auth requirement to `2.2.0`.

### Fixed
- Fixed Umami, Plausible, Matomo and GoatCounter sources failing with a missing class error on Craft 5.0 to 5.10.5, by requiring the `craftcms/url-validator` package.
- Fixed the Google Analytics Redirect URI on multi-site installs using headless mode or an empty `cpTrigger` including a `site` parameter that changed with the user’s site permissions and the site selected in the control panel. If you registered a Redirect URI ending in `site=…` with Google, update it to the **Redirect URI** now shown on the source before reconnecting.
- Fixed View analytics scopes for a Craft site under a sub-path of another domain (such as `https://example.ch/fr/`) including traffic from the whole domain, so figures for existing Views of these sites may drop.
- Fixed View analytics scopes for the primary Craft site not filtering widget data when the other sites use their own domains.
- Fixed View analytics scopes for a Craft site under a sub-path (such as `/de/`) also including pages from other paths that start with the same letters, such as `/design`.
- Fixed views with the path prefix `/` (Begins with or Contains) failing to save again with a “Path Prefix cannot be blank” error. These views are now saved with no scope, since `/` matches every page.
- Fixed views scoped to a disabled Craft site returning a “Craft site is unavailable” error through Craft’s HTTP MCP server.
- Fixed Metrix’s MCP tools rejecting `last30Days`, the default period they report, when Last 30 Days is turned off in **Enabled Periods**.
- Fixed Matomo widgets in a View scoped by hostname, or to a Craft site on its own domain, failing with an error about the site, token and report settings.
- Fixed Matomo widgets in a View scoped to a Craft site under a sub-path (such as `/fr/`) always showing zero.
- Fixed Matomo Referrer tables and pies always failing with a “check the site, token and report settings” error.
- Fixed Matomo Unique Visitors widgets, and Pageviews tables and pies by country, browser or city, showing 0 when Matomo doesn’t report that metric for the date range or report. They now show a message explaining why.
- Fixed Matomo Line and Bar charts for Today and Yesterday showing every hour as zero. They now show a message that hourly charts aren’t available for Matomo.
- Fixed Pirsch Table and Pie widgets showing 0 for every row when Pirsch doesn’t report the metric for that dimension, including the Content Performance preset’s Entry pages table. Entry pages now show their entries as page views, and other unsupported combinations explain which metrics Pirsch reports for that dimension.
- Fixed Plausible Page Views and Events tables and pies by Entry Page or Exit Page failing, including the Content Performance preset’s Entry pages table. Page views by entry or exit page now show entrances or exits, and Events by those pages explains which metrics Plausible reports instead.
- Fixed the Pirsch average visit duration counter averaging time on page across pages without weighting. It now reports the average session duration for the period, matching the chart.
- Fixed “from yesterday” on Today counters for Pirsch and Mixpanel sources comparing today so far with the whole of yesterday.
- Fixed Today counters on Google Analytics, Matomo and Simple Analytics sources comparing today so far with the whole of yesterday. Those providers only take whole dates, so the counter now shows “-” instead of a change from yesterday, and MCP returns `null`.
- Fixed Cloudflare Table and Pie widgets sending an invalid query for Page Views by Country or Requests, Bandwidth and Threats by Browser. They now explain which metrics Cloudflare reports for that dimension.
- Fixed Umami Line and Bar widgets for bounce rate, average visit duration or bounces charting page views instead. They now show a message that Umami can’t chart those metrics over time.
- Fixed custom periods with a yearly interval plotting a single month’s value for each year with Umami, Pirsch and Simple Analytics sources.
- Fixed Google Analytics bounce rates showing up to ten decimal places in widgets.
- Fixed Fathom Bounce Rate chart tooltips showing “-” instead of the percentage.
- Fixed the dashboard re-sending a failed Mixpanel or Google Analytics metadata request for every widget label, which slowed page loads while the provider was returning errors.
- Fixed Table and Pie widgets showing a single “total” row or a list of dates when their Common dimension isn’t supported by the source, such as preset widgets applied to Matomo, Cloudflare or Fathom. They now say the dimension isn’t available.
- Fixed Counter widgets showing a 0% change when the previous period had no data. The Counter now shows “-” instead, and MCP returns `null` for the change.
- Fixed the previous-period line on Line widgets dropping to zero for the rest of the day, week, month or year with the Today, Week to Date, Month to Date and Year to Date periods, and on days the previous month doesn’t have with Month to Date and Last Month.
- Fixed Line widgets showing an empty chart when a period had only one value, or a value with no data either side of it.
- Fixed Pie widgets for Bounce rate or Average visit duration showing an “Other” slice that added the smaller rows’ values together.
- Fixed Table widgets showing paths and some text values reversed and their column headings run together, and Pie widget legends and tooltips showing them reversed, for users with a right-to-left control panel language.
- Fixed widgets on a disabled source still loading data from the provider.
- Fixed widgets on a source whose provider is no longer installed showing an unknown method error instead of saying the provider isn’t available.
- Fixed concurrent loads and refreshes of the same Counter or Line widget each requesting the previous period from the provider again.
- Fixed a widget’s data being replaced by an error when Refresh was chosen again within a few seconds.
- Fixed the dashboard loading widgets one at a time, and blocking other control panel pages in the same browser, while widget data was fetched from the provider.
- Fixed the dashboard redrawing every widget’s chart whenever any widget loaded or a Realtime widget refreshed, which slowed down views with many widgets.
- Fixed the dashboard header controls overlapping on phone-width screens, which stopped New widget and Layout settings from being tapped, and the Layout settings panel running off the screen.
- Fixed widgets not being reorderable by drag on touch screens in the dashboard Layout settings panel and the preset editor.
- Fixed a widget’s date range or row limit changing, and the widget no longer following the dashboard date range, when its settings were saved and the current value wasn’t in the list.
- Fixed new widgets not following the dashboard date range when Last 30 Days is turned off.
- Fixed the Default Widget Period setting showing only while Inherit Dashboard Period was on, and new widgets that inherit the dashboard period using Today instead of Last 30 Days after the Widgets settings were saved.
- Fixed widget settings switching to another source and clearing the metric and dimension when the widget’s source is disabled or unavailable.
- Fixed `enabledPeriods` config groups past the fifth being merged together in the dashboard date-range menu.
- Fixed the dashboard and preset editor failing to load when the Enabled Widget Types setting includes a widget type that is no longer installed.
- Fixed a view whose widgets are all of a widget type that’s turned off showing “No widgets yet” and offering presets that can’t be applied. It now says the view’s widgets are hidden and why.
- Fixed the dashboard setup checklist asking to connect a source that was already connected but not enabled. It now says the source needs turning on.
- Fixed the dashboard setup checklist not showing after Metrix was uninstalled and reinstalled.
- Fixed the main Metrix nav item and breadcrumbs showing a permission error for users who can access Sources or Views but not the dashboard. They now go to the first Metrix page they can open, and users who can’t open any Metrix page no longer see the nav item.
- Fixed saving a source whose provider is no longer installed turning it into a Cloudflare source and losing its settings. The source’s edit page now says the provider can’t be found.
- Fixed users without the “Manage source credentials and connections” permission being unable to save any change to an Umami or Plausible source with a self-hosted Base URL.
- Fixed refreshing a provider’s zones, sites or properties failing on MySQL and MariaDB when the account has a large number of them.
- Fixed metrics and dimensions picked in the preset editor not being saved correctly, which could title widgets “Widget” or label them with a different metric once the preset was applied.
- Fixed preset widgets losing their source when project config was rebuilt or the preset was saved on an environment where that source doesn’t exist.
- Fixed the preset editor moving a preset widget to another source when saved on an environment where the widget’s source doesn’t exist. The editor now shows that source as unavailable and keeps it until you pick another. On sites with one source, the preset editor and widget settings now also show a widget’s unavailable source and let you move it to the configured one.
- Fixed Fathom Unique Visitors and Plausible Page widgets saved before Metrix 2.1 showing “Widget” or no Page label in their title and column headings.
- Fixed installing Metrix from project config that has no presets adding the default presets to that environment’s database only, which could make a later preset deploy fail.
- Fixed a fresh install writing the default presets to project config with placeholder widget types and an “uninstalled plugin” error, so the preset files changed again on their first save or a project config rebuild.
- Fixed project config deploys failing with a duplicate-key error when one preset took a name or handle that another preset gave up in the same deploy.
- Fixed an error when uninstalling Metrix while a Google Analytics source was connected.

## 2.3.0 - 2026-12-02

### Added
- Added read-only tools for Craft’s MCP server (Craft 5.12+), so AI clients can list sources and views, read widget data and query a source’s metrics over a period, following Metrix’s permissions and view scopes. See the [MCP docs](https://verbb.io/craft-plugins/metrix/docs/v2/integrations/mcp).

## 2.2.1 - 2026-11-29

### Fixed
- Fixed a high-severity information disclosure vulnerability.

## 2.2.0 - 2026-11-24

### Added
- Added a setup checklist to the dashboard for adding a source, connecting it and adding the first widgets or a preset. It only shows on new installs. Each step ticks itself off, and the checklist leaves once the first widget is added.
- Added an empty state to the Sources index with a New source button.

### Changed
- Updated the dashboard's empty views to Plugin Kit empty states, with one Add widgets menu holding the presets and a new widget.

## 2.1.10 - 2026-11-05

### Removed
- Remove npm audit from the test workflow.

## 2.1.9 - 2026-11-01

### Fixed
- Fixed the Enabled switch turning back on when a new preset failed to save.

## 2.1.8 - 2026-10-28

### Changed
- Retained compact widget period selectors with Plugin Kit’s `xxs` size.

### Fixed
- Fixed an error when formatting numeric money values in dashboard widgets.

## 2.1.7 - 2026-10-22

### Changed
- Updated Markdown-it to 14.3.3 and the frontend build toolchain to Vite 8.3.4.

## 2.1.6 - 2026-10-17

### Fixed
- Fixed a missing exception class reference in credential source requests.

## 2.1.5 - 2026-10-15

### Changed
- Updated Craft API usage to avoid deprecated calls.

### Fixed
- Fixed configuration-owned source settings being persisted to the database.
- Fixed unregistered dashboard date ranges being able to trigger OAuth reconnect handling.
- Fixed environment references not being consistently protected across supported Craft versions.
- Fixed provider settings being able to override a source's stored identity.
- Improved the security of stored source cache fingerprints.

## 2.1.4 - 2026-10-07

### Changed
- Require Verbb Base 3.0.20 or later so shared control-panel layouts use the current asset bundle namespace. ([verbb-base#3](https://github.com/verbb/verbb-base/issues/3))

## 2.1.3 - 2026-10-05

### Fixed
- Fixed a high-severity information disclosure vulnerability.
- Fixed a medium-severity server-side request forgery vulnerability.

## 2.1.2 - 2026-10-02

### Changed
- Updated the required version of `verbb/base` to 3.0.19.

## 2.1.1 - 2026-09-30

### Changed
- Keep OAuth callback redirects literal.
- Authorize OAuth connection management.
- Validate OAuth callback transactions.

## 2.1.0 - 2026-09-29

### Added
- Add a dedicated permission for managing Source credentials and connections. Existing non-admin Source managers must be granted this permission to continue managing credentials.
- Add new sources **Umami**, **GoatCounter**, **Simple Analytics**, and **Pirsch**.
- Add View **analytics scope** controls to filter widget data by Craft site, path prefix, or hostname.
- Add a Dashboard-level date range control, inherited widget periods, and previous-period comparison series.
- Add provider-neutral Common metrics and dimensions for widgets and presets, alongside each provider's native options.
- Add optional widget **title**, **subtitle**, and table/pie **row limit** settings.
- Add widget manual refresh and data freshness indicators.
- Add a batch widget data endpoint for API consumers.
- Add source capability metadata for custom control-panel integrations.

### Changed
- Rebuild the Dashboard UI on [Plugin Kit](https://docs.verbb.io/plugin-kit/react/).
- Improve keyboard and screen-reader access to widget controls, charts, tables, pagination, provider choices, and refresh actions.
- Reduce the dashboard's initial JavaScript by lazy-loading chart renderers, widget settings, and schema field controls.
- Improve widget data caching and invalidate affected caches when sources, views, credentials, or calendar periods change.
- Seed fresh installs with provider-neutral Website Overview, Content Performance, Acquisition, and Realtime presets.
- Reduce the Google Analytics OAuth scope to `analytics.readonly`.
- Use Matomo Reporting API breakdown methods for browser, country, city, and referrer dimensions.
- Require authenticated POST requests and the appropriate permissions when connecting, disconnecting, or managing sources, views, presets, and settings. ([GHSA-4q24-9q33-8335](https://github.com/verbb/metrix/security/advisories/GHSA-4q24-9q33-8335))
- Require the Views permission to change shared dashboard widget layouts.
- Require `verbb/auth` `^2.0.48` for secure OAuth callback transactions and reconnect handling when refresh tokens are permanently rejected.
- Route plugin settings through the plugin’s authorised settings controller.
- Link source setup screens to their provider guides and expand dashboard setup, provider prerequisites, configuration, and custom extension documentation.
- Update Plugin Kit and lodash dependencies to their patched releases.

### Fixed
- Fixed a high-severity information disclosure vulnerability. ([GHSA-4q24-9q33-8335](https://github.com/verbb/metrix/security/advisories/GHSA-4q24-9q33-8335))
- Fixed a high-severity server-side request forgery and information disclosure vulnerability.
- Fixed a medium-severity resource exhaustion vulnerability.
- Fixed information disclosure vulnerabilities.
- Fixed OAuth callback security and redirect handling.
- Fix dashboard permissions being unavailable in Craft Team and Enterprise.
- Fix source status, connection checks, credentials, and provider options retaining stale or invalid state.
- Fix Google Analytics and other OAuth sources staying connected after a permanently rejected refresh token.
- Fix date range boundaries, All Time chart ordering, rolling-period cache expiry, and Last 30 Days axis labels.
- Fix fractional metrics, bounce-rate scales, percentages, durations, and zero-value tooltips in widget reports.
- Fix invalid cache durations and real-time refresh intervals causing failed or repeated requests.
- Fix custom plot data transformers receiving aggregate reports instead of time series.
- Fix registered custom periods missing from date-range options and settings.
- Fix Cloudflare report queries, available history, bandwidth values, monthly totals, dimension breakdowns, API errors, and zone selection.
- Fix Fathom connection checks, site pagination, date filtering, visitor metrics, aggregate counters, and All Time queries.
- Fix Google Analytics account and property pagination, aggregate counters, and top-row ordering.
- Fix Matomo report ranges, dimension formatting, aggregate counters, pageviews, site selection with view-only tokens, and API errors.
- Fix Mixpanel event selection, series counts, service account connection checks, and All Time reports.
- Fix Plausible aggregate totals, page dimensions, and All Time queries.
- Fix stale source, view, and widget records after saving, reordering, or deleting them in the same request.
- Fix source, view, preset, and widget validation allowing invalid relationships, names, handles, or disabled types.
- Fix deleting sources and views from their edit pages, stale deleted-view forms recreating views, and Save and continue editing redirects.
- Fix project config rebuilding presets under the wrong key and preserve preset widgets when sources or dashboard views are unavailable.
- Fix unavailable custom sources and widgets preventing dashboards, presets, or layout settings from loading.
- Fix typo in `getNewWigetConfig()` to `getNewWidgetConfig()`.
- Fix widget API errors showing Guzzle’s truncated `(truncated…)` body instead of the full provider response.

### Fixed
- Fixed OAuth callback transaction validation.
- Fixed authorization for connecting and disconnecting OAuth sources.
- Fixed OAuth callback redirects being evaluated as Twig templates.

## 2.0.9 - 2026-09-14

### Fixed
- Fix the presets admin table after settings normalization.

## 2.0.8 - 2026-09-13

### Changed
- Normalize plugin settings.

## 2.0.7 - 2026-08-29

### Fixed
- Fix Matomo Site ID dropdown failing for API tokens without superuser access.
- Fix presets not always creating correctly on first install.
- Fix an error when viewing presets when invalid.
- Fix source status indicator.
- Fix source index status indicator.

## 2.0.6 - 2026-08-20

### Fixed
- Fix Last Week period date range and plot dimensions to consistently use the previous Monday–Sunday week.

## 2.0.5 - 2026-05-03

### Changed
- Bump `verbb/auth` to allow `firebase/php-jwt` 7.x.

## 2.0.4 - 2026-02-07

### Fixed
- Fix a redirect error when connecting to a source in the control panel.
- Fix an error when creating a new source.

## 2.0.3 - 2025-09-02

### Added
- Add Region, Browser, Device Type and OS to available dimensions for Fathom.

### Fixed
- Fix Fathom “Today” values for Counter widget.
- Fix Fathom grouping and sorting for some dimensions.

## 2.0.2 - 2025-07-18

### Changed
- Update English translations.

## 2.0.1 - 2025-05-01

### Added
- Add correct headers to Plausible source requests.
- Add support for setting the Base URL for self-hosted Plausible setups.
- Add full stack trace error messages to log files.

### Fixed
- Fix logging error.
- Fix Plausible real-time data for self-hosted installs.
- Fix connection visual state for some sources when connected.

## 2.0.0 - 2025-02-26

### Changed
- Now requires Craft 5.0+.

## 1.0.4 - 2026-05-03

### Changed
- Bump `verbb/auth` to allow `firebase/php-jwt` 7.x.

## 1.0.3 - 2025-09-02

### Added
- Add Region, Browser, Device Type and OS to available dimensions for Fathom.

### Fixed
- Fix Fathom “Today” values for Counter widget.
- Fix Fathom grouping and sorting for some dimensions.

## 1.0.2 - 2025-07-18

### Changed
- Update English translations.

## 1.0.1 - 2025-05-01

### Added
- Add correct headers to Plausible source requests.
- Add support for setting the Base URL for self-hosted Plausible setups.
- Add full stack trace error messages to log files.

### Fixed
- Fix logging error.
- Fix Plausible real-time data for self-hosted installs.
- Fix connection visual state for some sources when connected.

## 1.0.0 - 2025-02-26

### Added
- Initial release
