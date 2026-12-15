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
