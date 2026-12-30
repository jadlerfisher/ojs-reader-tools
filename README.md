# OJS Reader Tools

Eight independent plugins for Open Journal Systems 3.5. Choose the feature you need, download its compressed archive and follow the linked guide. You can install any combination without a Plugin Gallery listing.

| Plugin and setup guide | What it adds | Download for OJS |
| --- | --- | --- |
| [Social Preview Cards](socialPreviewCards/README.md) | Generate branded sharing images and link previews for published journal pages. | [Social Preview Cards 1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/socialPreviewCards-1.0.0.0.tar.gz) |
| [Publication Health Check](publicationHealthCheck/README.md) | Review published article metadata, galleys, DOI destinations and Crossref records. | [Publication Health Check 1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/publicationHealthCheck-1.0.0.0.tar.gz) |
| [Reading Appearance](readingAppearance/README.md) | Let readers switch between light, dark and system appearance. | [Reading Appearance 1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/readingAppearance-1.0.0.0.tar.gz) |
| [Enhanced Journal Feeds](enhancedJournalFeeds/README.md) | Sort articles by publication date and make enabled article and announcement feeds easier to find. | [Enhanced Journal Feeds 1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/enhancedJournalFeeds-1.0.0.0.tar.gz) |
| [Most Read Articles](mostReadArticles/README.md) | Display a ranked list of published articles with authors, page views and citation counts. | [Most Read Articles 1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/mostReadArticles-1.0.0.0.tar.gz) |
| [Issue Side Menu](issueSideMenu/README.md) | A table of contents grouped by section, the reader’s place in the issue, and previous and next links | [Issue Side Menu 1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/issueSideMenu-1.0.0.0.tar.gz) |
| [Passage Discussion](passageDiscussion/README.md) | Paragraph notes, replies, reports and an editor moderation queue | [Passage Discussion 1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/passageDiscussion-1.0.0.0.tar.gz) |
| [Citation Review](citationReview/README.md) | Searches for external citations and shows editor-approved works under **Cited by** | [Citation Review 1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/main/downloads/citationReview-1.0.0.0.tar.gz) |

**Start with Social Preview Cards** to give every article a shareable image, or try **Reading Appearance** and **Issue Side Menu** for simple reader controls. The guides include screenshots, prerequisites and checks for your own staging journal.

![Fictional journal article card with custom colors, author names and issue information](docs/social-card.jpg)

## Choose the features you need

- **Social Preview Cards** uses local PHP image tools and OJS fonts. Journal managers set branding in the dashboard.
- **Publication Health Check** provides a private report, CSV export and an on-demand check of the public article page. Crossref and DOI comparisons are optional.
- **Most Read Articles** uses processed OJS article-page views. It shows authors and either editor-approved citations from Citation Review or a dated Crossref count from an optional server command. Unavailable counts are identified.
- **Enhanced Journal Feeds** works with the bundled Web Feed and Announcement Feed plugins. Enable the sources you want.
- **Passage Discussion** and **Citation Review** need private server access to initialize tables and enroll editors. Discussion also needs [Inline HTML Galley](https://github.com/ulsdevteam/inlineHtmlGalley). Citation discovery needs an OpenAlex API key and a scheduled command.

![An example article in OJS with the section menu, a Discussion control, an approved citation and links to neighboring articles](docs/reader.png)

*The screenshots use fictional journal data. [See a discussion beside the passage](docs/discussion.png).*

## Install one plugin

1. Back up your OJS files and database and try the plugin on a staging copy first. Download its **.tar.gz** above. Keep the archive compressed for the OJS uploader. GitHub’s **Download ZIP** contains the entire project.
2. As a site administrator, open **Settings → Website → Plugins → Installed Plugins → Upload A New Plugin**. Select **Upload File**, choose the archive, wait for it to finish uploading and click **Save**. If uploads are disabled, use the command-line option in the guide or ask your hosting provider.
3. For Passage Discussion or Citation Review, complete the guide’s initialization and authenticator steps before enabling the plugin. Each uses its own enrollment. Select the journal you want and enable the plugin under **Generic Plugins**.
4. Open a published article in a private browser window. Check the result against the guide, including the public view before and after any editorial decision.

## Compatibility and limits

Tested with OJS **3.5.0-7**, the default theme, PHP **8.3**, MariaDB **10.11** and English interface labels. These are community plugins. Other versions, database drivers, custom themes and subscription workflows need their own staging checks. The examples assume OJS path-based URLs.

The article tools use `Templates::Article::Footer::PageFooter`. The most-read list and visible feed links use `Templates::Index::journal`. Reading preferences require JavaScript. The guides cover other hooks and requirements. No core edits are required on the tested theme.

Discussion and citation review keep separate records for each journal. They start with empty queues and include no previous journal data. Preserve the OJS encryption key across upgrades. Review local policies on moderation, data retention, external requests and cache handling before launch.

## Verify or build the downloads

[SHA-256 checksums](downloads/SHA256SUMS) cover all eight archives. From a checkout, use PHP 8.3 with DOM and mbstring for the offline tests and Python 3.10+ to verify or build the uploads.

```sh
php tests/offline.php
php tests/additional.php
python3 tools/package.py
python3 tests/packages.py
(cd downloads && sha256sum --check SHA256SUMS)
```

[Original plugin checks](docs/testing.md) · [Five additional plugins and test scope](docs/additional-plugins.md) · [GNU GPL version 3](LICENSE)

The two review plugins each include the required portion of [RobThree/TwoFactorAuth](https://github.com/RobThree/TwoFactorAuth), with its namespace scoped to the plugin. The original MIT notices are in [Passage Discussion](passageDiscussion/lib/totp/LICENSE) and [Citation Review](citationReview/lib/totp/LICENSE).
