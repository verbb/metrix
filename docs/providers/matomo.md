# Matomo
Follow these steps to configure Matomo Analytics for Metrix.

## Connecting to Matomo Analytics

### Connect to the Matomo API
1. Log in to your Matomo instance.
1. Go to **Personal > Settings > API**.
1. Copy your **Auth Token** and paste it into the **API Token** field in Metrix.
1. Enter your Matomo instance’s **Base URL** in the **API URL** field in Metrix (e.g., `https://verbb.matomo.cloud`).
1. Leave **Enabled** off and save the Source. Reopen it and click **Connect**.
1. Open the **Provider** tab and click the refresh button beside **Site ID** to load the available sites.
1. Select the intended **Site ID**, turn **Enabled** on, and save.
1. Reopen the Source and click **Connect** if it is shown as disconnected after saving the settings. Confirm a widget can load data for the selected site.

## Line and Bar Widgets
Metrix can’t get hourly figures from Matomo, so Line and Bar widgets need a period longer than a day. With **Today** or **Yesterday**, they show a message instead of a chart.

## Views Scoped to a Path
A View can limit its widgets to part of your site with an [analytics scope](docs:feature-tour/dashboard#multi-site-analytics-scope). Matomo stores each page address with its hostname, such as `example.com/fr/about`, and filters on the whole address. When a View’s **Scope** is **Path prefix**, Metrix only has the path, so **Begins with** and **Exact** never match on Matomo and the View’s widgets show no data.

For a Matomo source, set **Match** to **Contains**, or set **Scope** to **Craft site** and choose the site. **Contains** finds the path anywhere in the address, so `/fr` can also count pages such as `/blog/fresh-ideas`. A **Craft site** scope takes the hostname from the site’s base URL, so Matomo matches the site’s pages from the start of the address. This only works where the site’s base URL uses the hostname Matomo records, so on a development copy with its own hostname, the View’s Matomo widgets show no data.
