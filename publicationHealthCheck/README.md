# Publication Health Check

Give journal managers a read-only checklist of published articles. It highlights records worth reviewing, with optional checks of the public HTML, Crossref metadata and DOI redirects.

[Download Publication Health Check 1.0.0.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/publicationHealthCheck-1.0.0.0.tar.gz) · [All plugins](https://github.com/jadlerfisher/ojs-reader-tools#install-one-plugin) · [Checksums](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/downloads/SHA256SUMS)

![Fictional report with an empty abstract, a metadata difference and the public page check](https://github.com/jadlerfisher/ojs-reader-tools/raw/refs/heads/main/docs/publication-health.png)

## Install

Tested on OJS 3.5.0-7 with the default theme, PHP 8.3, MariaDB 10.11 and English. Use a backed-up staging installation first. You can install this plugin separately.

1. Download the compressed **.tar.gz** above. As site administrator, go to **Settings → Website → Plugins → Installed Plugins → Upload A New Plugin**. Choose **Upload File**, select the archive and click **Save**.
2. Under **Generic Plugins**, enable **Publication Health Check** for the journal you are testing. Repeat for additional journals.
3. Follow the checks below. Compare the result in a signed-out window and in a second journal where the plugin is disabled.

If uploads are unavailable, run these commands for a fresh install as the OJS application account from the OJS root, then continue at step 2.

```sh
tar -xzf /path/to/publicationHealthCheck-1.0.0.0.tar.gz -C plugins/generic
php lib/pkp/tools/installPluginVersion.php plugins/generic/publicationHealthCheck/version.xml
```

## Check an issue

1. Open **Publication Health Check** from the journal manager’s dashboard. The report covers current published records in published issues in batches of 25. It excludes submissions in progress and future article dates.
2. Look for missing titles, authors, abstracts, dates, DOI format problems and galley file records. A missing abstract can be intentional. PDF, HTML, remote and other labels describe the records in OJS. Open the actual file before judging its contents.
3. Choose **Inspect public page** for an article. The browser requests its landing page on the same origin without login cookies. It looks for common scholarly citation tags, DOI agreement, indexing restrictions, a canonical link and a PDF link. For a same-origin PDF it checks the HTTP headers. Redirects, external PDFs, subscription barriers or servers rejecting HEAD require manual review.
4. Select **Download page CSV** for the stored findings on this page. Browser results are temporary. Treat the file as an editorial record. Correct confirmed problems through the normal OJS workflow and repeat the check.

A check can register a normal page request in server logs or usage statistics. This report cannot establish indexing in Google Scholar, inspect PDF text or accessibility, validate every reference or certify DOI registration.

## Optional external comparison

No provider is contacted by opening the report. If you want external checks, review your journal’s policy and arrange a controlled, non-sandbox installation with PHP CLI, cURL, outbound HTTPS and write access to the OJS private files directory. Keep ordinary staging sandboxed. From the OJS root, replace `field` with the journal path.

```sh
php plugins/generic/publicationHealthCheck/refresh.php field --online
```

The explicit command sends supported public DOIs to the [Crossref REST API](https://www.crossref.org/documentation/retrieve-metadata/rest-api/) and [doi.org](https://doi.org/). It compares the title, registered resource URL when supplied and first DOI redirect with the journal’s article link. Alternative routing, redirects and other DOI agencies can explain differences. The command does not follow destination links, edit articles, deposit metadata or require an API key.

It refreshes at most 100 eligible records per run, skips results less than 24 hours old and stops on provider errors. Repeat for larger journals until caught up. For scheduled use, supply absolute PHP and script paths and stagger jobs. Check timestamps after a failure. Cached records under `files_dir/publicationHealthCheck/<id>/` contain provider metadata and timestamps. Disabling removes the report. Stop any external schedule separately and retain or remove cached files according to policy.

[Testing notes](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/docs/additional-plugins.md) · [GPLv3](LICENSE)
