# Release checks for the five additional plugins

Each plugin ships as a separate 1.0.0.0 upload. The original three archives retain their existing checksums. These community releases have no PKP certification.

## Automated test record

Testing used a disposable, sandboxed OJS 3.5.0-7 site with two fictional journal contexts, the default theme, PHP 8.3, MariaDB 10.11 and English. The active test journal used a non-default ID. The public examples use invented publications and simulated counts.

- Uploaded the five individual archives using **Upload A New Plugin** and enabled them in the journal. Ran the source and package tests listed in the [README](../README.md#verify-or-build-the-downloads), plus PHP and JavaScript syntax checks.
- **Social Preview Cards** generated images for the homepage, articles, issues, an announcement and public information pages. Saving new colors, artwork and footer text as a manager changed the article image URL and content. Checked login and preview exclusions.
- **Publication Health Check** showed an intentionally missing abstract and a simulated Crossref title mismatch. Inspected the signed-out HTML for missing tags and indexing restrictions. Downloaded CSV. Neither the signed-out user nor a regular reader could see either management screen.
- **Reading Appearance** followed a simulated dark system preference and retained the manual light and text-size choices after navigation. Checked the article, journal, issue, announcement and login layouts at 390 and 1440 pixels in Chromium.
- **Enhanced Journal Feeds** produced parseable RSS 2.0 and Atom XML for the active article and announcement plugins. Checked most recent titles and Atom update timestamps. Confirmed that the feed synopsis did not change an empty abstract in the journal.
- **Most Read Articles** ranked synthetic submission metrics. Tested two-author order, missing provider data, zero, one and multiple citations. A separate test with all eight tools active verified that a pending candidate did not count and approving it changed the public count from zero to one.
- Both optional provider clients were exercised outside the sandbox with a public example DOI. The checks received a Crossref reference count, a title, a resource URL and a first redirect from doi.org. The OJS sandbox refused online refreshes. The private cache and UI used synthetic records. No scheduled task was run.

## Before deploying

1. Back up your journal and test the exact uploads on staging. Check public, reader and manager access and an unrelated journal. Confirm correct behavior with shared caches and your theme.
2. Check representative long titles, local languages, header logos and contrast. Verify that no duplicate social tags, popularity widgets or appearance controls are active. Check cards and cached images when withdrawing a publication.
3. Compare the feed URLs and first entries with OJS. Check a recent item limit of one and an empty issue. Confirm RSS and Atom validity after OJS upgrades.
4. Compare an article with its source metadata, public HTML, DOI destination, registered title and galley response. For citations, verify an approved record, a withdrawal and a source with no coverage. Evaluate any outbound jobs separately under your data policy.
5. Disable one feature at a time. Check the remaining controls and browser console. If using the online commands, verify the actual scheduler, network, quotas and cached timestamps.

Other themes, alternate URL layouts, subscription sites, multilingual content, large archives and other OJS releases need local checks. Social platform caching and third-party rendering were not tested. The health report cannot determine whether a search engine has indexed an article.

## Releasing a change

Change the affected plugin’s four-part version, update its README and the download table, then run the build and package checks. The packager preserves existing archive bytes and refuses to overwrite a different tar payload under an existing version. Keep published assets available at their original URLs.
