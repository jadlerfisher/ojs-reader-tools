# Passage Discussion

Readers choose a paragraph, write a note or reply to an approved thread. Another person reviews every contribution. The article shows approved notes beside the text when Issue Side Menu is available, or above the full text when installed alone.

[Download Passage Discussion 1.0.1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/gallery-candidates/downloads/passageDiscussion-1.0.1.0.tar.gz) · [See an approved note](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/docs/discussion.png)

## Before you start

- Tested on OJS 3.5.0-7, PHP 8.3 with DOM, libxml and mbstring, MariaDB 10.11, the default theme and [Inline HTML Galley](https://github.com/ulsdevteam/inlineHtmlGalley) 1.4.0.2. Enable the bundled HTML Article Galley plugin and Inline HTML Galley. Check that a published article displays its HTML directly on the article page. PDF-only articles have no discussion panel.
- Use an open-access staging journal and a matched backup of the database, files, configuration and OJS encryption key. Use HTTPS for live logins. Exclude signed-in, session-specific and dashboard responses from shared caching. Check the client address reaching PHP if you use a reverse proxy.
- Arrange private terminal access for the administrator and editor, an authenticator app and a verified OJS account in an active journal manager or journal editor group with the manager role. Enable email validation and confirm that your readers can complete it.
- Review the supplied [discussion guidelines](locale/en/locale.po) with your editors. The interface is in English. Adapt the wording to your policy and review the actual retention behavior below.

## Install and open discussion

If you already installed this version from a Gallery, skip the upload and manual extraction. Continue with step 2. OJS creates the tables during installation and initializes the journal on first enable. Running `init` first also prepares the journal while the plugin is disabled. Repeating it preserves existing records.

1. As a site administrator, upload the compressed archive in **Settings → Website → Plugins → Installed Plugins → Upload a New Plugin**. Leave it disabled for setup. If uploads are disabled, use these two commands for a fresh install from the OJS root instead.

   ```sh
   tar -xzf /path/to/passageDiscussion-1.0.1.0.tar.gz -C plugins/generic
   php lib/pkp/tools/installPluginVersion.php plugins/generic/passageDiscussion/version.xml
   ```

2. From the OJS root, use the application’s PHP CLI and account. Replace `field` with the path in your journal URL, for example `field` in `/index.php/field`. Replace `42` with the editor’s numeric OJS user ID. Run these steps separately for each journal.

   ```sh
   php plugins/generic/passageDiscussion/manage.php field init
   php plugins/generic/passageDiscussion/manage.php field enroll 42
   ```

3. In a private interactive terminal, enter the displayed setup key into the editor’s authenticator as a time-based six-digit account with a 30-second period. Label it with the journal and **Discussion**. Enter a current code at the prompt. The transaction completes only after successful verification. Keep the setup key out of logs, screenshots and support requests. Enroll each additional moderator individually.
4. Enable **Passage Discussion** in the journal’s **Generic Plugins**. Open **Reader discussions** in the OJS dashboard, enter a fresh code, review the guidelines and choose **Reopen commenting**. New journals start paused. Re-running `init` preserves existing decisions and the current pause setting.
5. Use a second, email-verified **Reader** account to check a published article. Select **Discussion → Add a note**. Pick from **Passage** or choose **Choose in the article** and select a paragraph. Submit a short note. Confirm it stays private in a signed-out window until another editor approves it.

## Reader and editor workflow

Readers may submit up to 1,200 characters of plain text and two links per contribution, with a minute between posts. New accounts have two contributions per day during the first week, then ten per rolling day. Up to five may be pending. Use **Reply** on an approved thread, **Withdraw** on your own note or **Report** on someone else’s published note. The journal retains internal account IDs. Public notes show “Reader” or the moderator’s role.

Editors can approve, decline, hide, mark spam, restore a spam item to review or dismiss a report. Removing a thread also hides its replies. A report alone leaves a note public. Editors cannot approve their own work. Managers can pause new comments for the journal or suspend one reader’s participation for seven days. **Moderation history** lists decisions.

Paragraphs are matched by normalized text, occurrence and publication version. A new version starts a separate discussion. Replacing an HTML file in place can detach notes when paragraphs change or duplicates move. Prefer a new publication version. If your HTML uses `.article-body`, the picker uses its paragraphs. Otherwise it uses all paragraphs in the inline body.

### Optional limited assignments

For a verified user in an active OJS sub-editor group, grant one issue or section before enrollment. The arguments after the command are user ID, group ID, issue or section ID and duration in days (1–365). Choose only the scope needed. These example commands are alternatives.

```sh
php plugins/generic/passageDiscussion/manage.php field guest 51 7 12 30
php plugins/generic/passageDiscussion/manage.php field section 52 8 3 90
```

Enroll the assigned user with `enroll`. Access depends on the active group and expiry date. A user who also holds a manager role retains journal-wide access.

## Operations and privacy

- Verification lasts one hour in the current session. Wait for a fresh code after enrollment. Five unsuccessful attempts pause verification for 15 minutes. For a lost device, verify identity through your organization, run `php plugins/generic/passageDiscussion/manage.php field revoke 42`, then enroll the replacement. This enrollment is separate from Citation Review.
- The dashboard performs cleanup at most once daily when a verified moderator opens it. After 90 days it clears text and fingerprints on hidden, declined, spam and withdrawn notes and deletes closed reports. It deletes events after 180 days. Account links, approved notes, pending notes and open reports can persist. Include `pd_*` tables in privacy reviews and backups.
- The plugin filters the displayed HTML against an allowlist, removing scripts, embedded frames, forms, inline styles and other unsupported markup. Check media and links in staging. The original uploaded file stays unchanged. Use trusted, editorially reviewed HTML.
- If the panel is missing, verify initialization, publication and issue status, the first HTML galley and the presence of paragraphs. A custom theme needs `.page_article .inline_html_galley` and `{call_hook name="Templates::Article::Footer::PageFooter"}`. Clear compiled templates after changes.
- Pause posting from the dashboard to keep approved notes visible. To remove the interface, disable the plugin. Disabling retains data. Back up the tables before upgrades and follow your journal’s retention policy before any permanent removal.

Released under [GPLv3](LICENSE). The bundled subset of [RobThree/TwoFactorAuth 3.0.3](https://github.com/RobThree/TwoFactorAuth/tree/v3.0.3) is [MIT licensed](lib/totp/LICENSE). The included classes use a plugin-specific namespace so either plugin can run independently. No code is downloaded at runtime.

The plugin sends no notes or user information to external services. Review third-party content embedded in your article HTML separately.
