# Citation Review

Discover papers that cite your journal and let an editor check each match. Readers see only approved works in the **Cited by** panel. This plugin works independently of Passage Discussion, Issue Side Menu and OJS’s **How to Cite** tools.

[Download Citation Review 1.0.1.0](https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/gallery-candidates/downloads/citationReview-1.0.1.0.tar.gz) · [See a published example](https://github.com/jadlerfisher/ojs-reader-tools/blob/main/docs/reader.png)

## Install and verify

Tested on OJS 3.5.0-7, PHP 8.3 with cURL and mbstring, MariaDB 10.11 and the default theme. Use a staging copy and back up the files, database, configuration and encryption key. Use HTTPS on live journals and keep authenticated and dashboard responses out of shared caches. You need published DOIs, private terminal access, an email-verified OJS manager or journal editor with the manager role, and a time-based authenticator app.

If you already installed this version from a Gallery, skip the upload and manual extraction. Continue with step 2. OJS creates the tables during installation and initializes the journal on first enable. Running `init` first also prepares the journal while the plugin is disabled. Repeating it preserves existing records.

1. A site administrator can upload the compressed archive under **Settings → Website → Plugins → Installed Plugins → Upload a New Plugin**. Leave the plugin disabled during setup. If uploads are unavailable, use these two commands from the OJS root for a fresh manual installation instead.

   ```sh
   tar -xzf /path/to/citationReview-1.0.1.0.tar.gz -C plugins/generic
   php lib/pkp/tools/installPluginVersion.php plugins/generic/citationReview/version.xml
   ```

2. Run the following from the OJS root using the application account and matching PHP CLI. Replace `field` with the journal path in `/index.php/field` and `42` with the editor’s numeric OJS user ID. Initialize once per journal. The queue starts empty. Enroll each editor individually.

   ```sh
   php plugins/generic/citationReview/manage.php field init
   php plugins/generic/citationReview/manage.php field enroll 42
   ```

3. In a private interactive terminal, add the displayed key to the editor’s authenticator as a six-digit, 30-second time-based account. Label it with the journal and **Citations**. Confirm with a current code. Keep the key out of logs and screenshots. Passage Discussion uses its own enrollment.
4. Enable **Citation Review** in the journal’s **Generic Plugins**. Open **Citation review** in the dashboard with a fresh code. Verification lasts one hour. Verify the DOI count without contacting any external service.

   ```sh
   php plugins/generic/citationReview/manage.php field check
   ```

   Look for a positive `published_dois` count. Only current, published, dated articles in published issues with a supported DOI are eligible. Check your OJS DOI assignments and resolve duplicate DOIs. A new installation can show **Cited by 0** before discovery runs.

## Turn on discovery

The web reader never initiates a scan. You can leave discovery off and still review stored matches. To permit server scans on a live installation, add this section once to the OJS `config.inc.php` file.

```ini
[citation_review]
discovery_enabled = On
```

1. Keep staging in sandbox mode. The scan commands refuse to run there. The above switch applies across the installation. Each journal also needs its own enabled plugin, initialized queue, enrolled editor and scheduled command.
2. Get an [OpenAlex API key](https://help.openalex.org/api/authentication/) for paginated requests. Provide it as `OPENALEX_API_KEY` in the private environment of both the manual command and scheduled job. Keep it out of source control, shell history and command arguments. Allow outbound HTTPS to `api.openalex.org` and `api.crossref.org`.
3. Run `check` again. Confirm `api_key_set` and `discovery_enabled` are both true. Then run the first scan.

   ```sh
   php plugins/generic/citationReview/manage.php field now
   ```

4. Schedule `daily` once per hour using absolute paths. Replace both paths and the journal name below. Stagger different journals on a shared installation. Only one scan can hold the file lock at a time on a single host.

   ```cron
   15 * * * * /usr/bin/php /srv/ojs/plugins/generic/citationReview/manage.php field daily
   ```

A completed or partial scan covers a UTC calendar day. Other hourly calls return `already checked`. Four failed attempts stop automatic retries for the day. Use `now` for a manual retry after fixing the cause. A `partial` result indicates missing indexed DOIs or incomplete source metadata. A zero-match result says nothing about works absent from the index. The scanner is intended for modest collections, with a 15-minute request budget and a 10,000-candidate limit per scan.

## Review a match

In **Citation review → Awaiting review**, open the source and check the bibliography against the target title, authors and DOI. OpenAlex provides candidates. A matching [Crossref reference](https://www.crossref.org/documentation/retrieve-metadata/rest-api/) adds evidence. A missing reference list does not settle the decision.

- **Approve** publishes the reference on the article. Check it in a signed-out window. **Withdraw from article** removes it and returns it to review.
- **Decline** remembers the decision on later scans. **Return to review** reopens a declined record. **History** shows decisions.
- Each scan excludes work IDs and DOIs in the journal catalogue and sources matching the journal’s online or print ISSN. A shared publisher DOI prefix alone does not exclude another journal. Check that the ISSNs are correct in OJS.

## Data and recovery

Discovery sends published DOIs and work identifiers to OpenAlex and queries Crossref for citing DOIs. It stores bibliographic metadata, decisions, access events, user IDs and run summaries in `cr_*` tables. An API key is sent only to OpenAlex. Review provider terms and your retention policy before scheduling.

Five failed authenticator attempts pause verification for 15 minutes. For a lost device, verify the editor’s identity, run `php plugins/generic/citationReview/manage.php field revoke 42` and enroll again. Preserve the OJS encryption key.

If **Cited by** is missing, check the article’s current DOI, issue status and plugin initialization. A custom theme must call `{call_hook name="Templates::Article::Footer::PageFooter"}`. Clear compiled templates after changes. If checks go stale, inspect the job environment, API quota and network access.

To pause discovery for one journal, stop its scheduled job. To remove the reader and dashboard controls, disable the plugin. Existing records remain in the database.

Released under [GPLv3](LICENSE). The bundled subset of [RobThree/TwoFactorAuth 3.0.3](https://github.com/RobThree/TwoFactorAuth/tree/v3.0.3) is [MIT licensed](lib/totp/LICENSE). The included classes use a plugin-specific namespace so either plugin can run independently. No code is downloaded at runtime.
