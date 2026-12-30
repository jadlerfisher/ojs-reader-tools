# OJS Reader Tools

**Gallery candidates for staging.** These are community builds awaiting maintainer review. You can [install the public 1.0.0.0 packages](https://github.com/jadlerfisher/ojs-reader-tools/tree/main#install-one-plugin) without a Gallery listing.

Three independent plugins for Open Journal Systems 3.5. Give readers a way to browse the current issue, discuss a paragraph with other readers, or find papers that cite the article. Install any combination. Each plugin has its own folder, settings and installation guide.

| Plugin and setup guide | What it adds | Download for OJS |
| --- | --- | --- |
| [Issue Side Menu](issueSideMenu/README.md) | A table of contents grouped by section, the reader’s place in the issue, and previous and next links | [Issue Side Menu 1.0.1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/gallery-candidates/downloads/issueSideMenu-1.0.1.0.tar.gz) |
| [Passage Discussion](passageDiscussion/README.md) | Paragraph notes, replies, reports and an editor moderation queue | [Passage Discussion 1.0.1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/gallery-candidates/downloads/passageDiscussion-1.0.1.0.tar.gz) |
| [Citation Review](citationReview/README.md) | Searches for external citations and shows editor-approved works under **Cited by** | [Citation Review 1.0.1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/gallery-candidates/downloads/citationReview-1.0.1.0.tar.gz) |

**Start with Issue Side Menu** for the simplest installation. It needs only the plugin upload and enable steps. The other two need server access to enroll editors. Passage Discussion also needs [Inline HTML Galley](https://github.com/ulsdevteam/inlineHtmlGalley). Citation discovery needs an OpenAlex API key and a scheduled command.

![An example article in OJS with the section menu, a Discussion control, an approved citation and links to neighboring articles](docs/reader.png)

*The screenshots use fictional journal data. [See a discussion beside the passage](docs/discussion.png).*

## Install one plugin

You can use these archives without a Plugin Gallery listing. If you have a hosted journal and cannot upload plugins, send the archive link and its setup guide to your hosting provider.

1. Back up your OJS files and database and try the plugin on a staging copy first. Download its **.tar.gz** above. Keep the archive compressed for the OJS uploader. GitHub’s **Download ZIP** contains the entire project.
2. As a site administrator, open **Settings → Website → Plugins → Installed Plugins → Upload A New Plugin**. Choose **Upload File**, select the compressed archive, wait for the upload to finish and select **Save**. Look for the installed version number. If your host disables uploads, follow the command-line option in the plugin’s guide.
3. For Passage Discussion or Citation Review, complete the guide’s initialization and authenticator steps before enabling the plugin. Each uses its own enrollment. Select the journal you want and enable the plugin under **Generic Plugins**.
4. Open a published article in a private browser window. Check the result against the guide, including the public view before and after any editorial decision.

## Test through the OJS Plugin Gallery

The three candidates are available through an optional catalog for **OJS 3.5.0-7**. They have not been submitted to PKP. The manual upload above works without any change to your site's catalog.

1. On a staging server, review [the catalog](gallery.xml) and its package sources first. Only add catalogs you trust. Back up `config.inc.php` and record your existing `plugin_gallery_urls` setting.
2. In the existing `[security]` section, use a single active setting. The example keeps PKP’s default Gallery and adds the review catalog. If your site uses other catalogs, preserve their URLs and append only the new one. Skip this step if another catalog already provides any of these three plugins.

   ```ini
   plugin_gallery_urls = '["https://pkp.sfu.ca/ojs/xml/plugins.xml","https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/gallery-candidates/gallery.xml"]'
   ```

3. As a site administrator, go to **Settings → Website → Plugins → Plugin Gallery**. Search for the plugin by name, open it, review version **1.0.1.0**, then choose **Install → OK**. A cached list may take time to refresh. If the entry is missing, check the exact OJS version, JSON syntax and server access to `raw.githubusercontent.com`.
4. Follow steps 3 and 4 under [Install one plugin](#install-one-plugin). Discussion starts paused. Citation scans require separate configuration. Each plugin can be enabled for just the journals that need it.
5. Restore the previous catalog setting after testing. Removing a catalog leaves installed plugins in place. Disable any you no longer want. Restore the backup to roll back database changes. Avoid duplicate listings if PKP adds these products in the future.

See [OJS 3.5.0-7 configuration](https://github.com/pkp/ojs/blob/3_5_0-7/config.TEMPLATE.inc.php#L304-L306) and the [maintainer review guide](docs/review.md).

## Compatibility and limits

Tested with OJS **3.5.0-7**, the default theme, PHP **8.3**, MariaDB **10.11** and English interface labels. These are community plugins. Other versions, database drivers, custom themes and subscription workflows need their own staging checks. The examples assume OJS path-based URLs.

The plugins use the existing Smarty hook `Templates::Article::Footer::PageFooter`. JavaScript positions the controls in the article layout. With scripts disabled, the controls remain near the footer and some interactive features are unavailable. No core edits are required on the tested theme.

Discussion and citation review keep separate records for each journal. They start with empty queues and include no previous journal data. Preserve the OJS encryption key across upgrades. Review local policies on moderation, data retention, external requests and cache handling before launch.

## Verify or build the downloads

[SHA-256 checksums](downloads/SHA256SUMS) are provided for all archives. From a checkout, use PHP 8.3 with DOM and mbstring for the offline tests and Python 3.10+ to rebuild the uploads.

```sh
php tests/offline.php
python3 tools/package.py
(cd downloads && sha256sum --check SHA256SUMS)
```

[Testing and release checklist](docs/testing.md) · [GNU GPL version 3](LICENSE)

The two review plugins each include the required portion of [RobThree/TwoFactorAuth 3.0.3](https://github.com/RobThree/TwoFactorAuth/tree/v3.0.3), with its namespace scoped to the plugin. The original MIT notices are in [Passage Discussion](passageDiscussion/lib/totp/LICENSE) and [Citation Review](citationReview/lib/totp/LICENSE).

To contribute a translation, use each plugin’s `locale/en/locale.po` as a template and keep the message identifiers, placeholders and markup intact. [Report a security issue privately](SECURITY.md).
