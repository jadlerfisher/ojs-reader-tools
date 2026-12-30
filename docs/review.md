# Review the 1.0.1.0 candidates

These are AI-assisted community plugins awaiting human review. They have no PKP certification. Review and test each plugin separately before requesting a listing.

## Reproduce the checks

1. Start with a backed-up staging site running OJS 3.5.0-7. Use synthetic content and two journals. Keep the second journal disabled for these plugins. Keep sandbox mode on during the initial checks.
2. From a clean checkout, run `python3 tests/gallery.py` and `php tests/offline.php`. Verify the download checksums and follow the [testing checklist](testing.md). Review each plugin's PHP, templates, JavaScript, translation files, licenses and version metadata. Compare the installed code with the archive.
3. [Install via the staging catalog](../README.md#test-through-the-ojs-plugin-gallery) and follow each guide. Check both an authorized account and an account without journal access. Verify PHP logs and test with realistic cache settings.

| Plugin | What to verify |
| --- | --- |
| [Issue Side Menu](../issueSideMenu/README.md) | Grouping, reading position, keyboard navigation, first and last articles and phone layout. Keep unpublished articles out of the menu. |
| [Passage Discussion](../passageDiscussion/README.md) | A fresh installation starts paused. Enroll a verified editor, open posting and submit as a separate reader. Check moderation, reports, privacy, retained records, changed passages and rejected access from other journals. |
| [Citation Review](../citationReview/README.md) | Verify enrollment and DOI eligibility. Check approval, withdrawal and duplicate handling. Review external data flows, quotas and scheduling before a controlled live server test. |

## Before requesting a listing

Review the [PKP submission requirements](https://github.com/pkp/plugin-gallery#add-or-update-a-plugin) and [AI policy](https://pkp.sfu.ca/pkp-policy-ai/). Record the exact commit, versions tested, date, observed results, security review and any fixes. Check access controls, object ownership, CSRF protection, escaping, SQL queries, data retention and bundled dependencies. Verify the [private reporting address](../SECURITY.md).

The maintainer should describe their own review and testing in each submission, respond to reviewers personally and release fixes for affected dependencies. Never reuse a version number for a different published archive. Update the catalog, hashes, version and tests together for any changed package.
