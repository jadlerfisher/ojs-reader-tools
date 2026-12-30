# Reading Appearance

Let readers choose a light or dark palette, follow their device setting and enlarge article text. The controls use ordinary labelled selectors and work from the keyboard.

[Download Reading Appearance 1.0.0.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/readingAppearance-1.0.0.0.tar.gz) · [All plugins](https://github.com/jadlerfisher/ojs-reader-tools#install-one-plugin) · [Checksums](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/downloads/SHA256SUMS)

![Article in dark mode with appearance and article text controls](https://github.com/jadlerfisher/ojs-reader-tools/raw/refs/heads/main/docs/appearance.png)

## Install

Tested on OJS 3.5.0-7 with the default theme, PHP 8.3, MariaDB 10.11 and English. Use a backed-up staging installation first. You can install this plugin separately.

1. Download the compressed **.tar.gz** above. As site administrator, go to **Settings → Website → Plugins → Installed Plugins → Upload A New Plugin**. Choose **Upload File**, select the archive and click **Save**.
2. Under **Generic Plugins**, enable **Reading Appearance** for the journal you are testing. Repeat for additional journals.
3. Follow the checks below. Compare the result in a signed-out window and in a second journal where the plugin is disabled.

If uploads are unavailable, run these commands for a fresh install as the OJS application account from the OJS root, then continue at step 2.

```sh
tar -xzf /path/to/readingAppearance-1.0.0.0.tar.gz -C plugins/generic
php lib/pkp/tools/installPluginVersion.php plugins/generic/readingAppearance/version.xml
```

## Try the controls

1. Open the journal homepage. Look for **Appearance** and **Article text** at the top of the main content area.
2. Choose **Dark** or **Light**, then open another article and reload. Choose **System** to resume following the device’s color preference.
3. Choose **Large** or **Larger** on an article. Check the abstract and paragraphs in inline HTML, including on a phone. Select **Default** to return to the theme’s text size.
4. Use Tab to reach the controls. Check menus, links, focus indicators, forms, tables and figures on the journal’s active theme. Print preview hides the controls.

## How it works

Preferences stay in browser local storage under `ojs.appearance.<journal ID>` on that origin. Nothing is sent to an external service or written to a user profile. If storage is blocked the controls work for the current page. Different OJS installations sharing one origin and journal ID can share the same preference.

The plugin styles public OJS pages. It leaves image colors, separate PDF viewers and third-party frames alone. The default OJS theme is the reference layout. Custom themes, embeds and inline formatting may need CSS adjustments. Check for an existing appearance switch before enabling both. JavaScript and the OJS frontend head are required. The theme needs `.pkp_structure_main`, `main` or `[role="main"]`. Disable the plugin to remove the styling and controls. Saved preferences remain in the reader’s browser.

[Testing notes](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/docs/additional-plugins.md) · [GPLv3](LICENSE)
