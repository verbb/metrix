# Simple Analytics

Follow these steps to configure Simple Analytics for Metrix.

## Connecting to Simple Analytics

1. Log in to [Simple Analytics](https://www.simpleanalytics.com/).
2. In Metrix, create a Source and choose **Simple Analytics**.
3. Enter your site **Hostname** (e.g. `example.com`).
4. For private websites, paste an **API Key**. Public websites can leave it blank.
5. Check that **Timezone** matches Craft’s time zone. New sources start with Craft’s time zone filled in.
6. Turn **Enabled** on, save, and Connect.

## Time Zone

Simple Analytics counts each day, and each hour on Today and Yesterday charts, in the source’s **Timezone**. Metrix works out its periods in Craft’s time zone, so the two should match. Set **Timezone** to the same value as Craft’s time zone (such as `Europe/Amsterdam`), or to an environment variable that holds it. Leaving it blank uses `UTC`.

When **Timezone** is `UTC` on a site that uses another time zone, each day’s totals cover a different 24 hours from the dates shown, and a Today chart can show traffic in hours that haven’t happened yet. Change it to Craft’s time zone and save the source to fix this. Cached widget data refreshes when the source is saved.
