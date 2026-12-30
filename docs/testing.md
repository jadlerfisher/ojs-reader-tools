# Testing and release checklist

## Checks for 1.0.1.0

Automated checks used a disposable OJS 3.5.0-7 site with the default theme, PHP 8.3, MariaDB 10.11, English and synthetic publications. An isolated second Gallery feed served the candidate packages locally. The public PKP Gallery was unchanged.

- Installed each compressed archive via **Plugin Gallery → Install**. Enabled all three from **Installed Plugins**. Checked per-journal initialization and confirmed that new discussions were paused.
- Uploaded Issue Side Menu 1.0.0.0 using **Upload A New Plugin** and upgraded it to 1.0.1.0 through the test Gallery. Verified the current article number and issue size.
- Used Inline HTML Galley 1.4.0.2. Verified separate editor authenticator checks, reopening discussion, reader submission, moderation, public visibility after approval and the paragraph link.
- Approved a citation discovered with simulated API responses. Repeated initialization and discovery. Checked that the stored record was recognized and that sandbox mode prevented a live scan.
- Checked the three plugins alone, menu with citations and all three together at 390 and 1440 pixels. Tested private routes, public guidelines, PHP and JavaScript syntax, offline assertions and translation keys.

The maintainer still needs to review the source and repeat the relevant checks on staging. Live API access, scheduled jobs, other themes, other OJS versions and upgrades of the two review plugins are unverified.

## Checks for 1.0.0.0

A disposable OJS 3.5.0-7 installation used PHP 8.3, MariaDB 10.11, the default theme, two journal contexts and fictional articles. The test journal used a non-default context ID. The reader screenshots in this repository come from that installation.

- Registered each plugin with the other two absent. Repeated the discussion initialization and checked that decisions survived.
- Extracted all three packaged archives with PHP PharData. Verified SHA-256 checksums, PHP syntax and JavaScript syntax.
- Checked five configurations in Chromium at 390 and 1440 pixels. Tested each tool individually, the menu with citations, and all three together. Confirmed the expected controls appeared, the page fit the viewport, and the menu tracked the current article and next link.
- Used Inline HTML Galley 1.4.0.2 for the discussion tests. Exercised a verified reader’s paragraph selection and submission, an independent editor’s approval, the signed-out view before and after approval, and a jump back to the highlighted paragraph.
- Used synthetic OpenAlex and Crossref responses. Confirmed that the queue started empty, one match went to review, an editor’s approval made it public, and repeat scans preserved the decision. Confirmed sandbox mode blocks external discovery.
- Verified that signed-out visitors could read the guidelines and could not access the two private dashboards.

These checks did not use live citation APIs, run a real server cron schedule, exercise the OJS upload form, or test all themes, payment and subscription flows, or database engines. Use a staging copy to validate your own environment.

## Before a release

From the repository root, with PHP 8.3, DOM, mbstring, Node.js and Python 3.10+ installed, run the following on a Unix-like system.

```sh
find citationReview passageDiscussion issueSideMenu -name '*.php' -exec php -l {} \;
find citationReview passageDiscussion issueSideMenu -name '*.js' -exec node --check {} \;
php tests/offline.php
python3 tools/package.py
(cd downloads && sha256sum --check SHA256SUMS)
```

For a new version, update the affected `version.xml`, documentation and download links. Build from a clean checkout and check the archive contents before sharing. Each upload must contain exactly one top-level plugin directory with its own `version.xml` and license. Check that credentials, example accounts, journal configuration, private records and local files are absent.

## Staging checks

1. Try a new install and an upgrade on separate copies. Register each package, initialize any queues and enable only the desired features. Check a second journal where they remain disabled.
2. Check a single-article issue, the first and last articles of a longer issue, a future-dated item, and alternate public IDs. Verify links with the journal’s normal URL rewriting.
3. Check a reader’s signed-in view, a signed-out view, a fresh editor verification, and a staff account outside the intended scope. Confirm unpublished notes and staff pages never reach shared caches. Verify reporting, withdrawal, pause and recovery.
4. Review one citation, withdraw it, decline it, rerun discovery and confirm that the decision holds. Check the scheduler environment, UTC day boundary and failure reporting. Monitor provider quotas.
5. Confirm disabling one plugin leaves the others working and that re-enabling preserves prior decisions. Restore the backup on a separate copy before relying on it.
