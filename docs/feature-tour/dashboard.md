# Dashboard

The Metrix Dashboard displays analytics from your connected sources. Arrange charts, tables and counters into views for the people who need that information.

Each widget presents one part of the selected analytics data. For example, a content team can use a Sessions counter to see overall traffic, a line chart to spot changes over time and a table to identify popular pages. The examples below show how these presentation styles help answer different questions.

![Sessions line chart widget (two-thirds width)](../../screenshots/widget-sessions-line.png)

![Active users realtime counter widget](../../screenshots/widget-active-users.png)

![Sessions counter widget with period comparison](../../screenshots/widget-sessions-counter.png)

![Browser sessions pie chart widget](../../screenshots/widget-browser-pie.png)

![Operating system sessions table widget](../../screenshots/widget-os-table.png)

![Country sessions table widget with pagination](../../screenshots/widget-country-table.png)

Unlike Craft Dashboard widgets, which are configured per user, Metrix Views share one analytics layout with everyone who has permission to view it.

## Views

**Views** group widgets around an audience or task. Use the default View for general website traffic, or create a separate View for a campaign so its widgets stay together. Create and name Views under **Metrix → Views**, then select the View on the dashboard to work with its widgets.

### Permissions

User groups can be limited with:

- **Metrix → Dashboard** — access the dashboard (with nested permissions per view).
- **Metrix → Sources** — manage Sources.
- **Metrix → Manage views and dashboard layouts** — create and configure Views, and add, edit, reorder or remove their shared widgets.

See [Permissions](permissions.md) for the full list.

### Multi-Site / Analytics Scope

A View can optionally limit widget data to a **Craft site**, **path prefix**, or **hostname**. Use this when one analytics property (e.g. a single GA4 property) covers multiple Craft sites.

- **Craft site** — Metrix derives a hostname filter, a path filter or both from the site base URL.
- **Path prefix** — e.g. `/en` or `/fr/` for path-based multi-site.
- **Hostname** — e.g. `fr.example.com` for domain-based multi-site on one property.

For example, when one analytics property includes an English site under `/en` and a French site under `/fr`, edit the French View under **Metrix → Views**. Set **Scope** to **Path prefix**, enter `/fr` as **Path prefix**, and set **Match** to **Begins with**. On a Matomo source, choose **Contains** instead, or set **Scope** to **Craft site** and choose the French site. Save and compare a page breakdown with the provider to confirm only French paths are included.

Matomo stores each page address with its hostname, so a path prefix with **Begins with** or **Exact** never matches there and every widget in the View shows no data. [Views Scoped to a Path](docs:providers/matomo#views-scoped-to-a-path) on the Matomo page explains what **Contains** can also match.

If each Craft site has its own analytics property or Plausible site, create separate Sources and Views for those connections.

Providers that support View scope: **Google Analytics**, **Plausible** (path), and **Matomo**. Other sources ignore the scope.

Google Analytics Realtime widgets require an unscoped View because Google’s Realtime API does not support hostname or path filters.

## Presets

A **Preset** supplies a starting collection of widgets when you create a View. Choose one that matches your task, then review each widget's Source and metric against the connected provider. Presets are stored in plugin settings and project config, so they can be shared with the project's other configuration.

Fresh installs include seeded presets such as **Website Overview**, **Content Performance**, **Acquisition**, and **Realtime**. If the project already has Metrix’s project config, such as when you deploy to another environment, you get that project’s presets instead.

## Widgets

Widgets visualise data as charts, tables, or counters.

![Dashboard settings panel listing widgets for the current view](../../screenshots/dashboard-settings.png)

Widgets can take up 1, 2, or 3 thirds of the screen, and are responsive.

Manage the widget list from the view settings (or the Widgets tab when configuring presets):

![Widgets tab with line, counter, pie, and table widgets](../../screenshots/widgets.png)

### Widget Settings

![Widget settings for source, chart type, width, period, and metric](../../screenshots/widget-settings.png)

Choose the Source and the question the widget should answer. A metric is the value you want to measure, such as sessions or pageviews. A dimension groups that value, such as by page, country or browser. A table of popular pages therefore needs a pageview metric and a page dimension; a sessions counter needs only the metric.

Choose a chart type and width, then decide whether the widget should follow the View date range or use its own period. Give it a title that explains its purpose, such as “Most-read pages”; a subtitle can clarify the audience or filter. For a table or pie, set a row limit that keeps the result useful to scan.

Save the widget and check it against the same data in the provider account. Use **Refresh** in its actions menu to bypass cached data. The header records when that data was fetched, which helps distinguish an old result from a provider that has not received any new traffic.

### Widget Types

#### Bar
Vertical bars for comparing categories or time periods — e.g. daily traffic for the last 7 days.

#### Counter
A key metric at a glance, with a comparison to the previous period. With **Today**, the comparison covers yesterday up to the same time of day. Google Analytics, Matomo and Simple Analytics only take whole dates in a date range and can’t count yesterday up to a time of day, so a **Today** counter on those Sources shows “-” instead of a change from yesterday. Other periods compare as usual.

#### Line
Trends over time. Line widgets can also show a previous-period comparison series when the selected period supports it.

#### Pie
Proportions between segments — e.g. traffic by browser.

#### Realtime
Live activity (where the Source supports it).

#### Table
Rows and columns for ranked breakdowns — e.g. pages by pageviews.

## Periods

Once a View contains a widget, the dashboard header has a **date range** control. This selection applies while you are viewing the dashboard and resets when you reload or switch Views. Widgets with inheritance enabled use the selection, falling back to **Last 30 Days** when no dashboard range is selected; other widgets retain their own period. Choose **Use dashboard date range** from a widget’s actions menu to enable inheritance after selecting a dashboard range.

### Available Periods

- **Today**
- **Yesterday**
- **Last 7 Days**
- **Week to Date**
- **Last Week**
- **Last 30 Days**
- **Month to Date**
- **Last Month**
- **Last 12 Months**
- **Year to Date**
- **Last Year**
- **All Time**

### Comparing With the Previous Period

Counter widgets show how a figure has changed since the previous period, such as “+12% from previous 7 days”. **Last 7 Days** and **Last 30 Days** cover that many days including today, from midnight on the first day up to now. **Last 12 Months** covers this month up to now and the eleven months before it. Each is compared with the same number of whole days or months just before it, so the previous period is complete while the current one is still in progress.

As a result, the change reads lower than it should, most of all early in the day, or early in the month for **Last 12 Months**. With steady traffic, **Last 7 Days** shows a fall of about 14% just after midnight, because the current period is missing almost a whole day, and **Last 12 Months** shows a fall of about 8% early on the 1st. The gap shrinks as the day or month goes on.

When you need to compare two complete periods, choose **Yesterday**, **Last Week**, **Last Month** or **Last Year**, which compare finished days, weeks, months or years.
