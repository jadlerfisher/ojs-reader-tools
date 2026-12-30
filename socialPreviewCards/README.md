# Social Preview Cards

Give each published article, issue and announcement a branded link preview. OJS produces the 1200 × 630 JPEG on your server. The public HTML carries the Open Graph and large-image card tags, summary and image description.

[Download Social Preview Cards 1.0.0.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/socialPreviewCards-1.0.0.0.tar.gz) · [All plugins](https://github.com/jadlerfisher/ojs-reader-tools#install-one-plugin) · [Checksums](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/downloads/SHA256SUMS)

![Sample article card showing authors, journal branding and issue information](https://github.com/jadlerfisher/ojs-reader-tools/raw/refs/heads/main/docs/social-card.jpg)

## Install

Tested on OJS 3.5.0-7 with the default theme, PHP 8.3, MariaDB 10.11 and English. Use a backed-up staging installation first. You can install this plugin separately.

1. Download the compressed **.tar.gz** above. As site administrator, go to **Settings → Website → Plugins → Installed Plugins → Upload A New Plugin**. Choose **Upload File**, select the archive and click **Save**.
2. Under **Generic Plugins**, enable **Social Preview Cards** for the journal you are testing. Repeat for additional journals.
3. Follow the checks below. Compare the result in a signed-out window and in a second journal where the plugin is disabled.

If uploads are unavailable, run these commands for a fresh install as the OJS application account from the OJS root, then continue at step 2.

```sh
tar -xzf /path/to/socialPreviewCards-1.0.0.0.tar.gz -C plugins/generic
php lib/pkp/tools/installPluginVersion.php plugins/generic/socialPreviewCards/version.xml
```

## Choose your branding

1. Sign in as a **Journal Manager** for that journal. Open **Social Preview Cards** in the dashboard menu. The default design uses the journal name and acronym from OJS.
2. Enter an optional display name, short name and footer line. To use the journal’s existing header logo, tick the logo option. Set the logo under **Website → Appearance** in OJS. Use a local PNG or JPEG up to 4 MB and five million pixels. An unsupported or unavailable logo falls back to the short name.
3. Pick background and accent colors, a serif or sans serif title, and Waves or Orbit artwork. Choose **Save branding**. Inspect or download the refreshed homepage preview. These choices affect sharing images only.
4. Open a current public article, view the page source, find `og:image` and open its URL while signed out. Check the byline, colors, cropping, long titles and characters used by the journal. Repeat on the homepage, issue, archive, announcement and About pages. Share the landing page URL.

![Manager branding form and preview](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/docs/social-settings.png)

## Requirements and limits

- Use PHP GD with JPEG and FreeType, mbstring, the default OJS Lato fonts and mPDF FreeSerif fonts. The PHP account needs write access to the journal’s public directory. Use the standard OJS public directory path relative to the installation. With missing rendering support an image may be unavailable. Check the PHP log and original HTML.
- The plugin uses the current publication, browse-visible author names and issue details. It excludes private preview requests, unpublished items, file viewers, administration pages and journals requiring login to browse. Some themes or URL layouts can change the supported template names. Test before launch, especially for restricted publications and scripts outside the bundled fonts’ coverage.
- The plugin never calls a social platform or image service. A platform may fetch a public image and cache or crop it. Avoid duplicate tags from other Open Graph plugins or themes. Inspect the source and keep one provider active.
- A new file is generated on first visit after a change to the artwork inputs. Existing public JPEGs remain in `public/journals/<id>/socialPreviewCards/`. Review disk usage and delete obsolete images separately, especially following a withdrawal. Platform caches can persist. Disabling the plugin stops new tags and generation. It retains settings and images.

[Testing notes](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/docs/additional-plugins.md) · [GPLv3](LICENSE)
