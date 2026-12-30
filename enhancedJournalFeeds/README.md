# Enhanced Journal Feeds

Help readers subscribe to articles and announcements from the journal homepage. Keep the standard OJS feed URLs and show recent publications in publication order.

[Download Enhanced Journal Feeds 1.0.0.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/enhancedJournalFeeds-1.0.0.0.tar.gz) · [All plugins](https://github.com/jadlerfisher/ojs-reader-tools#install-one-plugin) · [Checksums](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/downloads/SHA256SUMS)

![Follow this journal with article and announcement RSS and Atom links](https://github.com/jadlerfisher/ojs-reader-tools/raw/refs/heads/main/docs/feeds.png)

## Install

Tested on OJS 3.5.0-7 with the default theme, PHP 8.3, MariaDB 10.11 and English. Use a backed-up staging installation first. You can install this plugin separately.

1. Download the compressed **.tar.gz** above. As site administrator, go to **Settings → Website → Plugins → Installed Plugins → Upload A New Plugin**. Choose **Upload File**, select the archive and click **Save**.
2. Under **Generic Plugins**, enable **Enhanced Journal Feeds** for the journal you are testing. Repeat for additional journals.
3. Follow the checks below. Compare the result in a signed-out window and in a second journal where the plugin is disabled.

If uploads are unavailable, run these commands for a fresh install as the OJS application account from the OJS root, then continue at step 2.

```sh
tar -xzf /path/to/enhancedJournalFeeds-1.0.0.0.tar.gz -C plugins/generic
php lib/pkp/tools/installPluginVersion.php plugins/generic/enhancedJournalFeeds/version.xml
```

## Turn on the feeds

1. Under **Installed Plugins**, enable OJS’s **Web Feed** for articles and/or **Announcement Feed** for news. For news, also enable announcements in Website Settings. Publish sample content on staging.
2. Open the settings of the enabled feed plugins. For articles, choose recent publications or the current issue. Set your item limits. Choose a display location that includes the homepage if you want the **Follow this journal** links there.
3. Open the journal homepage while signed out. Follow the RSS and Atom links or paste them into a feed reader. Your browser may display raw XML. Inspect alternate feed links in the HTML source.
4. Confirm the newest articles and active announcements appear first. Check a recent item limit of one. Compare the first item with the issue date and article publication dates. Edit an older article on staging and make sure it does not jump ahead of a newer publication.

## Scope and troubleshooting

The plugin enhances OJS’s standard WebFeedGatewayPlugin and AnnouncementFeedGatewayPlugin. It labels RSS 2.0 and Atom discovery links, orders recent articles before the limit is applied and orders the returned articles by publication date, issue, section and sequence. It supplies a short title-based synopsis when an abstract is blank, without saving a change. Announcement RSS 2.0 and Atom use the newest active announcements. Atom uses ISO timestamps.

Disabled source plugins provide no links. The visible strip uses `Templates::Index::journal` in the OJS journal homepage template. A custom theme may omit that hook. If links are missing, check display scope, source plugins and cached templates. Test on upgrades because the feed collector depends on OJS 3.5 query conventions.

No third-party service, subscription, analytics or scheduled job is added. A reader can choose a separate feed service that requests the public feed. Disable this plugin to revert to the OJS feed behavior. No article or announcement records are altered.

[Testing notes](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/docs/additional-plugins.md) · [GPLv3](LICENSE)
