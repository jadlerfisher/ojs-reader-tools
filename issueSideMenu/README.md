# Issue Side Menu

Give readers an **In this issue** menu alongside an article. It follows the order and section titles in OJS, numbers articles continuously, marks the current article and adds previous and next links at the end. On narrow screens the menu folds above the article.

[Download Issue Side Menu 1.0.1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/gallery-candidates/downloads/issueSideMenu-1.0.1.0.tar.gz) · [Example in OJS](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/docs/reader.png)

## Install

Tested on OJS 3.5.0-7 with the default theme. This plugin works independently and adds no tables or scheduled jobs. Start on a backed-up staging installation.

If you already installed this version from a Gallery, skip the upload and manual extraction. Continue with step 2.

1. In **Settings → Website → Plugins → Installed Plugins**, a site administrator can choose **Upload a New Plugin** and select the compressed archive.
2. Under **Generic Plugins**, enable **Issue Side Menu** in the journal. Repeat the enable step in each journal that wants the menu.
3. Visit an article landing page in a published issue with at least two current published articles. Look for **Reading now**. Try selecting an article in another section, then use **Previous article** to go back. The first article has no previous link, and the last has no next link.

### Manual installation

If plugin uploads are disabled, run these commands from the OJS root for a fresh installation. Substitute your actual download location. Use your OJS application account and matching PHP version.

```sh
tar -xzf /path/to/issueSideMenu-1.0.1.0.tar.gz -C plugins/generic
php lib/pkp/tools/installPluginVersion.php plugins/generic/issueSideMenu/version.xml
```

Then follow steps 2 and 3. When copying from source, place only the `issueSideMenu` directory inside `plugins/generic` and run the same registration command.

## Use and customize

- Reorder sections and articles in the OJS issue’s table of contents. The menu reads them at page load. It skips unpublished and future-dated publications and hides itself for single-article issues.
- With at least 760 pixels of available layout width, the menu sits beside the article. Otherwise, open the **In this issue** disclosure above the text. Keyboard users can press Enter or Space on the summary and Tab through links.
- A theme with a fixed header can set `--ism-top` on `.ism-layout` to provide clearance. Override `--ism-color` on `#ism-side` and `#ism-turn` in the journal stylesheet to change the accent. Keep text contrast readable.
- If Passage Discussion is present, its panel shares this column. Each plugin still works on its own.

## Troubleshooting and removal

Check an article landing page, as the menu does not replace a PDF viewer. Confirm the issue has multiple eligible articles and clear compiled templates after installation. A custom theme needs a `.page_article` wrapper containing `{call_hook name="Templates::Article::Footer::PageFooter"}` once. Without JavaScript the menu appears near the footer. Inspect your theme’s grid rules if columns overlap.

Disable **Issue Side Menu** to restore the original layout. You can remove the folder after disabling it in every journal.

Released under [GPLv3](LICENSE).

The menu uses the local OJS issue and article records. It sends no data to external services.
