# Review all eight OJS Reader Tools

**These are candidates for human review.** The public PKP Gallery has not received these submissions. This branch combines the three earlier review builds with the five existing public packages. It keeps the same published files and versions. Use [the illustrated instructions and downloads](../README.md#choose-a-plugin) or [the optional test Gallery](../README.md#test-through-the-ojs-plugin-gallery).

## What you need

- Use a private staging copy of **OJS 3.5.0-7**. Put a restorable copy of the database, files, configuration and encryption key aside. Leave sandbox mode on, suppress mail, deposits and unrelated jobs, and use fictional people and articles. Try the default theme before your own theme.
- In journal A, prepare an issue with four published articles in two sections. Give one article two authors, an HTML full text with paragraphs and a DOI. Include one PDF-only article, a missing abstract, a long title with accents and an ampersand, a future item, and an unpublished submission. Add two dated announcements. Use at least one processed article page view for the ranking test.
- Have an administrator install each plugin. Use separate browser profiles for a verified manager and reader, plus a signed-out window. Leave the plugins off in journal B and check it separately. Keep a second reader available to report a note.
- Install one plugin at a time. In **Settings → Website → Plugins → Plugin Gallery**, check the name and version and choose **Install → OK**. In **Installed Plugins → Generic Plugins**, enable it for journal A. For the last two plugins below, follow the guide’s server setup and private editor enrollment first.

![The optional local test Gallery showing all eight reader tools](guide/gallery-test.png)

## Walk through the journal

Record what happened as you go. A passing result in one journal or browser says nothing about an untested environment. The links in the first column open the relevant setup guide.

| Plugin and version | What to do | What a pass looks like |
| --- | --- | --- |
| [Issue Side Menu](../issueSideMenu/README.md) 1.0.1.0 | Open the second article, cross a section boundary, go back, try the first and last articles, then open the menu by keyboard at phone width. | The reading marker follows the article, numbering matches the issue, no drafts or future titles leak and there is no menu on a one-article issue. |
| [Reading Appearance](../readingAppearance/README.md) 1.0.0.0 | Select Dark and Larger, reload, open another article, choose System and Default, try a phone and print preview. | Text is readable, links and focus remain visible, choices persist for this journal when storage is available, PDFs keep their controls and journal B has no switch. |
| [Enhanced Journal Feeds](../enhancedJournalFeeds/README.md) 1.0.0.0 | Enable the built-in Web Feed and Announcement Feed. Check all four RSS and Atom links, limit recent items to one, switch to current issue, then disable news. | A feed reader shows the newest eligible entries, uses the requested issue or limit and handles special characters. Only links for enabled homepage sources appear. |
| [Social Preview Cards](../socialPreviewCards/README.md) 1.0.0.0 | Save two designs, try the journal logo, inspect `og:image` in page source for public articles and the homepage, and check a preview and a login page. | The new 1200 × 630 image shows the correct public title, byline and issue. There is only one provider of the tag. No draft image appears. A reader cannot change branding. |
| [Publication Health Check](../publicationHealthCheck/README.md) 1.0.0.0 | As manager, find the missing abstract, inspect the public page, export the page CSV, then correct the test record and reopen the report. Try the same dashboard link as a reader. | The report never edits a record. The CSV covers only the current page and excludes temporary results. Unpublished records stay out and the reader cannot open the report. |
| [Most Read Articles](../mostReadArticles/README.md) 1.0.0.0 | Compare the top six or fewer items with processed all-time article page views. Check author order, file-only downloads, a missing DOI and a known zero. Revisit after Citation Review. | Public authors appear under the title. Downloads do not increase views. Unavailable differs from zero. Approved and Crossref totals are labeled separately and never summed. |
| [Passage Discussion](../passageDiscussion/README.md) 1.0.1.0 | Enable HTML Article Galley and Inline HTML Galley. Verify the editor and reopen commenting. Have a separate reader submit a note on paragraph two. Check it while signed out before and after approval. Reply, report, hide, then pause. | Starts paused. PDF-only articles have no panel. Pending notes stay private and self-approval is blocked. Public approvals attach to the correct passage. Hidden replies leave the public page. Check moderator scopes, retention and changed publication versions. |
| [Citation Review](../citationReview/README.md) 1.0.1.0 | Enroll the editor separately. Run the offline DOI check. Compare a known source with the actual bibliography. Approve, withdraw and decline, then repeat discovery in a permitted environment. | Only approved works appear under Cited by. Withdrawal removes the work and lowers its approved count. Repeated scans preserve decisions without duplicates. Other journals cannot see or change them. |

## What still needs a person

1. **Review the source.** Open each plugin’s PHP, templates, translations, scripts and styles. Trace a reader request and any staff action from permission check to output. Check journal and record ownership, private pages, escaping, CSRF checks for changes, database queries, errors and caches. Check keyboard operation and contrast. Seek a qualified OJS developer’s review where needed.
2. **Test the external paths separately.** Keep the ordinary staging site sandboxed. With a host, use only an isolated environment approved for outbound requests, with public DOIs, no unrelated jobs and no production secrets. Verify the opt-in [health comparison](../publicationHealthCheck/README.md#optional-external-comparison), [citation counts](../mostReadArticles/README.md#optional-standalone-citation-counts) and [citation discovery](../citationReview/README.md#turn-on-discovery). Confirm the requesting job, payloads, credentials, quotas, dates and behavior after provider errors. Verify the real scheduler where claimed. Disclose any missing evidence. A simulated match cannot verify a live service.
3. **Check the combination.** Enable all eight. Compare desktop and phone, reader and staff, and journal A and B. Disable and re-enable one tool at a time. Check logs, saved choices and earlier decisions. Stop test jobs and restore the original catalog setting. Verify an upgrade from 1.0.0.0 for the three 1.0.1.0 candidates on a separate copy.
4. **Own each submission.** Record plugin, archive checksum, versions, theme, date, reviewer, action, actual result, limits and fixes. Verify the [private reporting address](../SECURITY.md), contact details and your ability to ship fixes for bundled dependencies. Review the MIT-licensed RobThree/TwoFactorAuth 3.0.3 subset in the two review tools. Keep authenticator keys and personal records out of evidence.
5. **Make eight independent decisions.** Keep unresolved access, privacy, incorrect counts or data-loss issues on hold. Check the [current PKP template](https://github.com/pkp/plugin-gallery/blob/main/.github/pull_request_template.md) yourself. Disclose the AI assistance, describe your own code review and tests in your own words and respond personally to reviewers. Follow the [PKP release guide](https://docs.pkp.sfu.ca/dev/plugin-guide/en/release), [AI policy](https://pkp.sfu.ca/pkp-policy-ai/) and [submission instructions](https://github.com/pkp/plugin-gallery#add-or-update-a-plugin). Submit only a reviewed entry against a fresh upstream branch. A changed archive requires a new version and fresh checks.

## Reproduce the package checks

From this review branch with Python 3.10+ and PHP 8.3 with DOM and mbstring, run the commands below. The online flag fetches only the public GitHub archives. Omit the flag for offline checks.

```sh
python3 tests/packages.py
python3 tests/gallery.py --online
php tests/offline.php
php tests/additional.php
(cd downloads && sha256sum --check SHA256SUMS)
```

[Automated evidence and remaining gaps](gallery-checks.md) · [Earlier three-plugin checks](testing.md) · [Earlier five-plugin checks](additional-plugins.md)
