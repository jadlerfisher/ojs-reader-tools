# Most Read Articles

Show the six most viewed published articles on the journal homepage. Each title links to its article. Browse-visible authors sit directly below the title, followed by page views and the available citation count.

[Download Most Read Articles 1.0.0.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/mostReadArticles-1.0.0.0.tar.gz) · [All plugins](https://github.com/jadlerfisher/ojs-reader-tools#install-one-plugin) · [Checksums](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/downloads/SHA256SUMS)

![Most read articles with author names, all-time views and sample citation counts](https://github.com/jadlerfisher/ojs-reader-tools/raw/refs/heads/main/docs/most-read.png)

## Install

Tested on OJS 3.5.0-7 with the default theme, PHP 8.3, MariaDB 10.11 and English. Use a backed-up staging installation first. You can install this plugin separately.

1. Download the compressed **.tar.gz** above. As site administrator, go to **Settings → Website → Plugins → Installed Plugins → Upload A New Plugin**. Choose **Upload File**, select the archive and click **Save**.
2. Under **Generic Plugins**, enable **Most Read Articles** for the journal you are testing. Repeat for additional journals.
3. Follow the checks below. Compare the result in a signed-out window and in a second journal where the plugin is disabled.

If uploads are unavailable, run these commands for a fresh install as the OJS application account from the OJS root, then continue at step 2.

```sh
tar -xzf /path/to/mostReadArticles-1.0.0.0.tar.gz -C plugins/generic
php lib/pkp/tools/installPluginVersion.php plugins/generic/mostReadArticles/version.xml
```

## Read the numbers

1. Enable OJS usage statistics and confirm the normal OJS processing jobs are running. Open the journal homepage after the statistics have been processed.
2. Compare an entry against the article’s author order and its OJS abstract or article-page metrics across the full available date range. Counts are all-time totals for the submission, including earlier versions. Ties use submission ID. PDF requests and other galley downloads do not add to the page-view ranking.
3. Check the citation label. The plugin uses one source at a time and never adds the two counts.

| Label | Meaning |
| --- | --- |
| Editor-approved | If [Citation Review](https://github.com/jadlerfisher/ojs-reader-tools/tree/main/citationReview) is enabled and initialized, count approved works for this journal, submission and current DOI. Pending, declined and withdrawn records do not count. Zero means none approved. |
| Crossref and date | Otherwise, use the last successful count for this DOI from the optional refresh below. The date is UTC. [Crossref coverage](https://www.crossref.org/services/cited-by) depends on deposited references and may differ from editorial totals. |
| Citations unavailable | No supported DOI or no usable count. An unavailable value is never represented as zero. |

## Optional standalone citation counts

The list works without Citation Review. To show provider counts without it, use PHP CLI with cURL on a controlled, non-sandbox installation. From the OJS root as the application user, replace `field` with the journal’s URL path and run the following command.

```sh
php plugins/generic/mostReadArticles/refresh.php field --online
```

For automatic updates you can run the command from cron. Adjust both absolute paths and the journal name. Run separately for each journal.

```cron
15 3 * * * /usr/bin/php /srv/ojs/plugins/generic/mostReadArticles/refresh.php field --online
```

Only this explicit job sends eligible public DOIs from the top six to the [Crossref REST API](https://www.crossref.org/documentation/retrieve-metadata/rest-api/). It uses `is-referenced-by-count`, skips results less than a day old and needs no API key. Reader requests never trigger a provider call. Refreshes use the journal’s private `files_dir/mostReadArticles/<id>/` cache. Check timestamps if the job fails. No personal usage records are exported.

## If the list is missing

The list needs at least one processed article-page view and the homepage hook `Templates::Index::journal`. Journals requiring site login are excluded. Confirm that your theme or inline galley integration records page views. A journal with only file downloads has no page-view ranking. Disable duplicate Most Read blocks and check mobile layout. Disabling this plugin removes the list. Stop any cron job separately. OJS statistics, saved counts and Citation Review decisions remain intact.

[Testing notes](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/docs/additional-plugins.md) · [GPLv3](LICENSE)
