# OJS Reader Tools

**Review branch for OJS 3.5.0-7.** These eight separate plugins are awaiting maintainer review. No submission has been made. [Start the review](docs/review.md) · [Try the test Gallery](#test-through-the-ojs-plugin-gallery) · [Return to public releases](https://github.com/jadlerfisher/ojs-reader-tools/tree/main)

Eight free plugins for journals using **Open Journal Systems (OJS) 3.5**. Pick one or combine several. Each has its own download, and you can install it directly in OJS without waiting for a Plugin Gallery listing.

[Choose a plugin](#choose-a-plugin) · [Install it](#install-one-plugin) · [Customize it](#make-it-your-own) · [Ask your host](#ask-your-host) · [Fix a problem](#if-something-looks-wrong)

**One article, two ways to share it.** Both images came from the same OJS article. The journal manager changed the artwork, colors, typeface and footer in [Social Preview Cards](#social-preview-cards).

| Waves with the journal’s initials | Orbit with a custom short name |
| --- | --- |
| ![Teal sharing card with gold waves, the initials FNE and a serif title for A season in the salt marsh](docs/guide/card-waves.jpg) | ![Cream sharing card for the same article with rust circles, FIELD, a sans serif title and the footer Ecology in practice](docs/guide/card-orbit.jpg) |

*The screenshots use a fictional journal, Field Notes in Ecology. The articles, names, statistics and citation matches are examples. Select an image to see it at full size.*

## Choose a plugin

**Trying your first plugin?** Start with **Reading Appearance** to see a change on the homepage right away. If you have an issue with several articles, **Issue Side Menu** is another easy first install.

The plugin names jump to illustrated directions below. The last column downloads the file you upload to OJS. Issue Side Menu, Passage Discussion and Citation Review are **1.0.1.0**. The other five are **1.0.0.0**. The files below match the [review catalog](gallery.xml).

| I want to… | Show me how | What I’ll need | Download |
| --- | --- | --- | --- |
| Put our branding on shared links | [Social Preview Cards](#social-preview-cards) | A journal manager and a server that can create images | [Cards .tar.gz](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/57c7d164b8007ff4ae1fe3b14d967000fdafe8ed/downloads/socialPreviewCards-1.0.0.0.tar.gz) |
| Help readers move through an issue | [Issue Side Menu](#issue-side-menu) | Two or more published articles in one issue | [Menu .tar.gz](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/058dc66ba5532dc3a8c41aef0cc953dd0788efe8/downloads/issueSideMenu-1.0.1.0.tar.gz) |
| Offer dark mode and larger text | [Reading Appearance](#reading-appearance) | A browser with JavaScript enabled | [Appearance .tar.gz](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/57c7d164b8007ff4ae1fe3b14d967000fdafe8ed/downloads/readingAppearance-1.0.0.0.tar.gz) |
| Help people follow articles and news | [Enhanced Journal Feeds](#enhanced-journal-feeds) | At least one built-in OJS feed enabled | [Feeds .tar.gz](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/57c7d164b8007ff4ae1fe3b14d967000fdafe8ed/downloads/enhancedJournalFeeds-1.0.0.0.tar.gz) |
| Show popular articles, authors and citations | [Most Read Articles](#most-read-articles) | OJS view statistics and an optional citation source | [Most Read .tar.gz](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/57c7d164b8007ff4ae1fe3b14d967000fdafe8ed/downloads/mostReadArticles-1.0.0.0.tar.gz) |
| Find missing or inconsistent publication details | [Publication Health Check](#publication-health-check) | A journal manager and a published issue | [Health Check .tar.gz](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/57c7d164b8007ff4ae1fe3b14d967000fdafe8ed/downloads/publicationHealthCheck-1.0.0.0.tar.gz) |
| Let readers discuss a paragraph | [Passage Discussion](#passage-discussion) | Open-access HTML, a moderator and server setup | [Discussion .tar.gz](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/058dc66ba5532dc3a8c41aef0cc953dd0788efe8/downloads/passageDiscussion-1.0.1.0.tar.gz) |
| Review citations before showing them to readers | [Citation Review](#citation-review) | Article DOIs, an editor and server setup | [Citations .tar.gz](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/058dc66ba5532dc3a8c41aef0cc953dd0788efe8/downloads/citationReview-1.0.1.0.tar.gz) |

## Install one plugin

The example uses **Issue Side Menu**. For another plugin, use its own file and name in the same steps.

### 1. Get the right file

Ask your site administrator to back up the database, files and configuration, including the OJS encryption key. Try the plugin on a **staging site**, a private copy where you can test changes before readers see them.

Download one file from the table. For this example, look for `issueSideMenu-1.0.1.0.tar.gz` in Downloads. **Keep it compressed.** If your browser unpacks it automatically, save the original link again with automatic unpacking turned off. GitHub’s green **Code → Download ZIP** button gives you the entire project, which the plugin uploader cannot use.

### 2. Find the upload button

Sign in as the **site administrator**, choose the test journal and go to **Settings → Website → Plugins → Installed Plugins**. Select **Upload A New Plugin**. If you only have a journal account or the button is missing, [send your host this request](#ask-your-host).

![Website Settings with Plugins and Installed Plugins selected and Upload A New Plugin outlined in orange](docs/guide/plugins.png)

### 3. Upload the file and save

Select **Upload File** and choose the `.tar.gz` file. Wait for the green check beside its name. Check the name, then select **Save**. If it is the wrong file, choose **Change File** before saving.

![Upload File button under Select plugin file](docs/guide/upload.png)

![The Issue Side Menu archive has a green check and Save is highlighted](docs/guide/save.png)

### 4. Turn it on for your journal

**Installing adds the plugin to the OJS site. Enabling turns it on for one journal.** On a site with several journals, check the journal name at the top before you continue.

> **Pause here for Passage Discussion or Citation Review.** Leave these two disabled until your host and editor finish the private setup in the [Discussion guide](passageDiscussion/README.md#install-and-open-discussion) or [Citation guide](citationReview/README.md#install-and-verify). Each needs its own authenticator entry.

Return to **Installed Plugins**, scroll to **Generic Plugins** and tick the **Enabled** box beside the plugin name. Repeat this step for any other journal that wants it.

![Issue Side Menu with the Enabled checkbox selected](docs/guide/enable.png)

### 5. Check the result

Open a private browser window so you can see the site as a signed-out reader. For **Issue Side Menu**, open an article in a published issue with at least two articles. Start on the page with the title and abstract. Look for **In this issue**, follow a title and check that **Reading now** moves with you.

Other tools appear in different places. Use the [examples below](#make-it-your-own) to check your plugin. For a private report or review queue, sign back in with the appropriate journal account.

<details>
<summary>Where are the journal manager’s tools?</summary>

Look down the left side of the dashboard, below **Tools**. This example shows all four dashboard links together. Your list depends on which plugins are enabled and your role in the journal.

![OJS dashboard menu with Social Preview Cards, Publication Health Check, Citation review and Reader discussions below Tools](docs/guide/dashboard.png)

</details>

## Test through the OJS Plugin Gallery

The eight candidates are available through an optional catalog for **OJS 3.5.0-7**. They have not been submitted to PKP. The manual upload above works without any change to your site's catalog.

1. On a staging server, review [the catalog](gallery.xml) and its package sources first. Only add catalogs you trust. Back up `config.inc.php` and record your existing `plugin_gallery_urls` setting.
2. In the existing `[security]` section, use a single active setting. The example keeps PKP’s default Gallery and adds the review catalog. If your site uses other catalogs, preserve their URLs and append only the new one. Skip this step if another catalog already provides any of these eight plugins.

   ```ini
   plugin_gallery_urls = '["https://pkp.sfu.ca/ojs/xml/plugins.xml","https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/gallery-candidates/gallery.xml"]'
   ```

3. As a site administrator, go to **Settings → Website → Plugins → Plugin Gallery**. Search for the plugin by name, open it, compare its version with the table above, then choose **Install → OK**. A cached list may take time to refresh. If the entry is missing, check the exact OJS version, JSON syntax and server access to `raw.githubusercontent.com`.
4. Follow steps 4 and 5 under [Install one plugin](#install-one-plugin). Discussion starts paused. Citation scans require separate configuration. Each plugin can be enabled for just the journals that need it.
5. Restore the previous catalog setting after testing. Removing a catalog leaves installed plugins in place. Disable any you no longer want. Restore the backup to roll back database changes. Avoid duplicate listings if PKP adds these products in the future.

![Local staging Gallery with the eight candidates and Reading Appearance highlighted](docs/guide/gallery-test.png)

*This is our test catalog. The public PKP Gallery does not list these candidates.*

See [OJS 3.5.0-7 configuration](https://github.com/pkp/ojs/blob/3_5_0-7/config.TEMPLATE.inc.php#L304-L306) and the [maintainer review guide](docs/review.md).

## Make it your own

[Cards](#social-preview-cards) · [Issue menu](#issue-side-menu) · [Reading controls](#reading-appearance) · [Feeds](#enhanced-journal-feeds) · [Most read](#most-read-articles) · [Health check](#publication-health-check) · [Discussion](#passage-discussion) · [Citations](#citation-review)

### Social Preview Cards

**Where to go** — Sign in as a journal manager and choose **Social Preview Cards** in the dashboard. These settings change the image people see when they share a public link. Your website theme stays the same.

1. Leave **Journal display name** and **Short name** blank to use your OJS journal name and initials. To use a different label on the image, type it here.
2. Choose the colors, title typeface and artwork. To reproduce the [two cards at the top](#ojs-reader-tools), try the settings below. The codes beginning with `#` are colors. Paste the code in the **Hex** field, or enter the three **RGB** numbers for red, green and blue.
3. Select **Save branding**. The preview shows the **journal homepage**. Use **Download preview** to keep a 1200 × 630 JPEG.

| Setting | Teal and gold | Cream and rust |
| --- | --- | --- |
| Journal display name | Leave blank | Leave blank |
| Short name | Leave blank | `FIELD` |
| Use the journal header logo | Off | Off |
| Footer text | Leave blank | `Ecology in practice` |
| Background | `#123e4b` · RGB 18, 62, 75 | `#f9eace` · RGB 249, 234, 206 |
| Accent | `#ffd078` · RGB 255, 208, 120 | `#a43a22` · RGB 164, 58, 34 |
| Title typeface | Serif | Sans serif |
| Artwork | Waves | Orbit |

![Saved cream and rust settings next to the matching homepage preview and Download preview link](docs/guide/card-settings.png)

**Prefer your logo?** Set the journal header logo in **Settings → Website → Appearance**. Check **Use the journal header logo when available** and save again. Use a local PNG or JPEG up to 4 MB and five million pixels. The short name appears if the plugin cannot use the file.

**Check an article before sharing.** Open a public article while signed out. Right-click the page, choose **View page source** and search for `og:image`. Open the address in that tag’s `content` field in a new tab. Check the title, authors, issue and any accents in names. Share the **article page address** so people can reach the article. Social sites can keep an older image for a while.

[Full card guide and server requirements](socialPreviewCards/README.md) · [A third design in navy and peach](docs/social-card.jpg) · [Its settings](docs/social-settings.png)

### Issue Side Menu

**Change the order in OJS.** In **Issues**, open the issue’s table of contents. Arrange the sections and articles in the order you want readers to follow. The menu uses those titles and that order. A single-article issue has no menu.

On a wide screen the menu sits beside the article. On a phone, tap **In this issue** above the title to open it. The number **2 of 4** means the reader is on the second of four articles.

| On a phone, before tapping | After tapping **In this issue** |
| --- | --- |
| ![Closed issue menu above the title A season in the salt marsh](docs/guide/menu-closed.png) | ![Open menu with four articles in two sections and the second marked Reading now](docs/guide/menu-open.png) |

#### Change the menu color

The journal’s style sheet controls the accent. Here is the same desktop menu with one color changed.

| Original teal | Berry |
| --- | --- |
| ![Default teal menu heading and teal Reading now marker](docs/guide/menu-teal.png) | ![Berry heading, issue link and Reading now marker after uploading the style sheet](docs/guide/menu-berry.png) |

1. Go to **Settings → Website → Appearance → Advanced**. Look for **Journal style sheet**.
2. **If the field is empty**, open [issue-menu-berry.css](docs/examples/issue-menu-berry.css) and use GitHub’s **Download raw file** button. **If you already have a style sheet**, keep a backup and add the lines below to a copy of your existing file. Uploading just the example would replace your other styles.
3. Use **Upload File** under **Journal style sheet**, choose your `.css` file and select **Save**. Refresh an article. Check the heading, **Reading now**, and the previous and next links below the article.

```css
body #ism-side,
body #ism-turn {
  --ism-color: #733457;
}
```

To use your own color, replace `#733457` with a dark brand color that keeps white lettering easy to read. To undo the example, restore your original file or remove the sample if the field was empty.

<details>
<summary>Show me where to upload the style sheet</summary>

![Website Settings, Appearance, Advanced with the Journal style sheet upload button highlighted](docs/guide/upload-stylesheet.png)

</details>

[Full menu guide, keyboard controls and fixed headers](issueSideMenu/README.md) · [See the whole desktop article](docs/reader.png)

### Reading Appearance

**Each reader chooses their own settings.** Open an article and look just above the title and navigation links. Choose **Dark** under **Appearance** and **Larger** under **Article text**. Compare the abstract in the two examples.

| Light with default text | Dark with larger text |
| --- | --- |
| ![Light article page with default text and a three-line abstract](docs/guide/light.png) | ![The same abstract in larger type on a dark background, wrapping to four lines](docs/guide/dark.png) |

Open a second article in the same browser. The choices should follow you for this journal if the browser allows local storage. Choose **System** to follow your device’s light or dark setting and **Default** to return to the journal’s text size. Text size affects abstracts and article text displayed as HTML. A separate PDF viewer keeps its own controls.

[Full reading guide and theme checks](readingAppearance/README.md)

### Enhanced Journal Feeds

**Choose what people can follow.** A feed lets someone see new publications in a feed reader without checking the website each day. This is what the journal homepage looks like with both articles and announcements turned on.

![Follow this journal with separate Articles RSS, Articles Atom, Announcements RSS and Announcements Atom links](docs/feeds.png)

1. In **Installed Plugins**, enable **Web Feed Plugin** for articles. For news, enable announcements in Website Settings and the **Announcement Feed** plugin. You can use either source or both.
2. Expand the small arrow beside **Web Feed Plugin** and click **Settings**. These choices live in the built-in OJS plugin.

![Expanded Web Feed Plugin row with Settings highlighted](docs/guide/feed-settings.png)

3. Choose a display option that includes the **homepage**. For a journal that publishes as articles are ready, choose a fixed number of recent publications and enter `10`. For a journal that releases complete issues, choose **Display items in current published issue**. Select **OK**.
4. If you use the announcement feed, check its display settings too. Open the homepage while signed out and select an **RSS** or **Atom** link under **Follow this journal**. A page of XML code is normal. Copy that address into a feed reader and check that the newest item comes first.

<details>
<summary>Show me the settings for the 10 most recent articles</summary>

![OJS Web Feed Plugin settings with all pages selected and a fixed number of 10 recent publications](docs/guide/feed-options.png)

</details>

[Full feeds guide and troubleshooting](enhancedJournalFeeds/README.md)

### Most Read Articles

**Check the journal homepage.** The list ranks up to six published articles by all-time article page views processed by OJS. The author names come from the article’s public author list. A PDF download does not add a page view.

**Where do the citation numbers come from?** The label under each article tells you which source the plugin used. In this example, *A season in the salt marsh* has **974 views** in both lists. Its one approved citation and seven Crossref citations answer different questions.

| Which works did our editors approve? | How many citations does Crossref report? |
| --- | --- |
| ![Most read list with Mina Patel and Sam Bell beneath the second title, 974 views and one editor-approved citation](docs/guide/most-approved.png) | ![Same ranking with 974 views and seven citations from a dated Crossref count](docs/guide/most-crossref.png) |

- **Editor-approved** appears when [Citation Review](#citation-review) is set up and enabled. Only works approved for the current article DOI count.
- **Crossref** and a date appear when Citation Review is inactive and the host has run the [optional Crossref refresh](mostReadArticles/README.md#optional-standalone-citation-counts). Its totals depend on references available to Crossref.
- **Citations unavailable** means there is no usable count. A zero means the source reported none. The plugin never adds the two sources together.

If the list is missing, ask your host to confirm that OJS has processed at least one article page view. A new journal may need to wait for its statistics to run.

[Full Most Read guide and scheduling instructions](mostReadArticles/README.md)

### Publication Health Check

**Start with one flagged article.** As journal manager, open **Publication Health Check** in the dashboard. This private report leaves your records unchanged.

1. In the example, *Night surveys along the estuary* has a yellow **Check missing abstract** flag. Open the article and decide whether an abstract belongs there. An editorial may intentionally have none.
2. Select **Inspect public page** to see what the article page tells a visitor’s browser when they are signed out. Check warnings against the content you actually publish. An HTML-only article may have no PDF link.
3. Select **Download page CSV** to save up to 25 records from the current page for your team. The browser’s temporary inspection results stay out of the spreadsheet.
4. Correct confirmed problems in the usual OJS publication workflow, then reopen the report to check your changes.

![Publication Health Check with an inspected public page, a missing abstract flag and an example Crossref title difference](docs/publication-health.png)

The local report works on its own. The example also includes optional Crossref and DOI comparisons. Those require a [separate server command](publicationHealthCheck/README.md#optional-external-comparison).

[Full health check guide and limits](publicationHealthCheck/README.md)

### Passage Discussion

**Before you turn it on**, follow the [Discussion setup guide](passageDiscussion/README.md#before-you-start) with your host. Enable **HTML Article Galley** and [Inline HTML Galley](https://github.com/ulsdevteam/inlineHtmlGalley). Check that readers can see the full article paragraphs directly on the article page. A PDF alone cannot provide selectable paragraphs.

A new journal starts with comments paused. Choose who will moderate, review the [discussion guidelines](passageDiscussion/templates/guidelines.tpl) and set up a verified moderator account with its own authenticator entry.

1. **As the editor**, open **Reader discussions**, enter a fresh code and select **Reopen commenting**. You can use **Pause new comments** later.
2. **As a reader**, sign in with a different, email-verified account. On the article, open **Discussion → Add a note**. Pick a passage or use **Choose in the article** to select a paragraph. Write a question and select **Submit for review**.
3. **While signed out**, check that the new note is still private. As the editor, open **Awaiting review**. Read the note alongside the paragraph before choosing **Approve**, **Decline** or **Mark as spam**. Editors cannot approve their own notes.
4. Reload the signed-out article after approval. Follow the paragraph link and check the note appears beside the intended passage. The journal retains the account ID even when the public label says **Reader**.

| What a reader submits | What visitors see after approval |
| --- | --- |
| ![Reader choosing paragraph two and asking about tidal timing before submitting for review](docs/guide/write-note.png) | ![Approved note labeled Reader with a link to paragraph two and the passage excerpt](docs/guide/approved-note.png) |

<details>
<summary>Show me how to open comments and review a note</summary>

The first screen shows where to reopen commenting. The second shows the editor’s decision buttons after a reader submits a question.

![Reader discussions dashboard with Reopen commenting and a notice that new contributions are paused](docs/guide/paused.png)

![Editor reviewing the reader’s question in context with Approve, Decline and Mark as spam buttons](docs/guide/moderation.png)

</details>

[Full moderation and privacy guide](passageDiscussion/README.md) · [See the note alongside the full article](docs/discussion.png)

### Citation Review

**Decide which references appear under Cited by.** This tool finds other publications that may have cited your articles. Each article needs a published digital object identifier (DOI), the permanent identifier that looks like `10.5555/field.32` in the example.

1. Work with your host through [installation and editor verification](citationReview/README.md#install-and-verify). This tool has its own enrollment, even if you already moderate discussions.
2. The queue starts empty. To discover new matches, your host needs to [enable discovery](citationReview/README.md#turn-on-discovery), provide an OpenAlex API key privately and schedule scans. Leave ordinary test sites in sandbox mode. The example shows a stored test match with discovery off.
3. In **Citation review → Awaiting review**, open the proposed source. Check its reference list against your article’s title, authors and DOI. Choose **Approve** for a confirmed citation or **Decline** for a mismatch. Leave uncertain matches in the queue.

![Editor reviewing a possible citation with the target article, DOI evidence and Decline and Approve buttons](docs/guide/review.png)

4. In a signed-out window, open the article and expand **Cited by**. The approved work should appear there. To reverse an approval, open the **Approved** list and use **Withdraw from article**.

![Public Cited by panel with one editor-approved reference to Salt marsh restoration and the timing of tidal floods](docs/guide/cited-by.png)

[Full citation guide, scheduling and recovery](citationReview/README.md) · [How approved works count in Most Read](#most-read-articles)

## Ask your host

If your library, university or publisher runs OJS, copy this request and fill in the brackets. Send the link to the plugin’s full guide from its section above.

> Please install **[plugin name]** on a backed-up test copy of **[journal name and URL]**. The download and instructions are at **[guide link]**. Please check our OJS version and theme, install the individual .tar.gz file and let me know where I can test it. For Passage Discussion or Citation Review, please leave it disabled until we complete the private editor setup together. Please check with me before scheduling any external checks.

For your host, each full guide includes a manual installation option for sites where the upload button is unavailable. Keep passwords, authenticator setup keys and API keys out of messages and screenshots.

## If something looks wrong

| What happened | What to try first |
| --- | --- |
| OJS rejects the upload | Check the filename against the [download table](#choose-a-plugin). Use one intact `.tar.gz` file. If the plugin is already installed, ask the administrator about upgrading it. |
| I installed it and nothing changed | Check **Enabled** in the correct journal. Try a signed-out window and the page named in the example. Look in the dashboard for private tools. |
| It works on the test theme only | Ask your host to clear compiled templates on the test copy and check the theme requirements in the plugin’s guide. |
| A shared link still shows our old image | Check the image URL in the page source. If that image is current, the sharing service may be reusing a saved copy. Check for a second plugin creating preview tags. |
| I need to undo a change | Untick **Enabled** for that journal. Restore any style sheet you changed and have your host stop related scheduled jobs. Disabling can leave settings, images, records and browser preferences in place. |

### Before going live

- Test a long title, a phone screen, a keyboard and a signed-out reader. If you host multiple journals, check a second journal where the plugin is off.
- For editor tools, confirm that ordinary readers cannot open staff pages or see unapproved material. Keep a backup and check that you can restore it.
- Review moderation, data retention, external requests and caching with your team. Agree on who will maintain the plugin and check it again after OJS upgrades.

[Back to downloads](#choose-a-plugin) · [Installation steps](#install-one-plugin)

## Compatibility and limits

These community plugins were tested with **OJS 3.5.0-7**, the default theme, **PHP 8.3**, **MariaDB 10.11** and English interface labels. The discussion tests used Inline HTML Galley **1.4.0.2**. Test other versions, themes, database drivers, URL layouts and subscription workflows on your own staging site.

The examples use path-based URLs. In server commands, replace `field` with the journal path, such as `field` in `/index.php/field`. The article tools use `Templates::Article::Footer::PageFooter`. Most Read and the homepage feed links use `Templates::Index::journal`. The default theme required no OJS core edits.

Passage Discussion and Citation Review keep separate records for each journal. Preserve your OJS encryption key across upgrades. Keep authenticated and dashboard responses out of shared caches.

## Verify or build the downloads

The [SHA-256 checksums](downloads/SHA256SUMS) cover the eight candidates and the three earlier releases. Editors using the upload steps above can skip this section.

From a checkout, use PHP 8.3 with DOM and mbstring for the offline tests and Python 3.10+ for packaging. To verify the existing downloads, run the following from the project folder.

```sh
php tests/offline.php
php tests/additional.php
python3 tests/packages.py
python3 tests/gallery.py --online
(cd downloads && sha256sum --check SHA256SUMS)
```

To build archives from source, run `python3 tools/package.py` before repeating the checks.

[Original plugin checks](docs/testing.md) · [Five additional plugins and test scope](docs/additional-plugins.md) · [GNU GPL version 3](LICENSE)

The two review plugins each include the required portion of [RobThree/TwoFactorAuth](https://github.com/RobThree/TwoFactorAuth), with its namespace scoped to the plugin. The original MIT notices are in [Passage Discussion](passageDiscussion/lib/totp/LICENSE) and [Citation Review](citationReview/lib/totp/LICENSE).
