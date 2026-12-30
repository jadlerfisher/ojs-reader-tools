# Gallery candidate test record

**30 December 2026 · Automated checks only.** [Human review is still required](review.md). No PKP submission or PKP review took place.

## Which files were tested

The [catalog](../gallery.xml) uses immutable Git commit URLs. The public archives matched the local copies byte for byte. The three older 1.0.0.0 archives retained in the [checksum file](../downloads/SHA256SUMS) support upgrade testing. Only the eight candidates below are listed.

| Version | Plugins | Source and package snapshot |
| --- | --- | --- |
| 1.0.1.0 | Issue Side Menu, Passage Discussion, Citation Review | [058dc66](https://github.com/jadlerfisher/ojs-reader-tools/tree/058dc66ba5532dc3a8c41aef0cc953dd0788efe8) |
| 1.0.0.0 | Reading Appearance, Enhanced Journal Feeds, Social Preview Cards, Publication Health Check, Most Read Articles | [57c7d16](https://github.com/jadlerfisher/ojs-reader-tools/tree/57c7d164b8007ff4ae1fe3b14d967000fdafe8ed) |

Compatibility is deliberately limited to OJS **3.5.0-7** (`3.5.0.7` in the XML). The isolated sites used the default theme, English, PHP 8.3.38, MariaDB 10.11.20, the bundled HTML Article Galley and Inline HTML Galley 1.4.0.2. Browser checks used Chromium with fictional accounts, publications, DOIs, view totals and citation records.

## Results

- The eight-entry test catalog, the eight individual XML entries, the upstream catalog plus each entry separately and a combined test catalog passed the [PKP XML schema at eee840c](https://github.com/pkp/plugin-gallery/tree/eee840c515df23829b3aed0d0cbf7b0a5aff5e5a). Each proposed patch added one new product without editing existing entries and passed `git apply --check` against that revision. These are local checks. PKP runs its own CI on submitted changes.
- All eight candidates passed the package, source, metadata, English label and digest checks. The offline PHP suites reported 22 passes. PHP syntax checks passed for 53 files installed from the packages.
- OJS installed all eight from the **Plugin Gallery** tab on a clean site using a local mirror of the XML and package files. The mirror replaced only package origins for the isolated network. Public GitHub downloads were verified separately. Each plugin was disabled and restored individually. The second journal had no added homepage controls.
- A second OJS site started with the three 1.0.0.0 uploads. An editor approved a test note and citation. All three upgrades through the Gallery to 1.0.1.0 succeeded. The reading marker, approved note and citation were present afterward.
- At 390 and 1440 pixels the article controls appeared once, the phone menu opened with Enter, section navigation worked and there was no horizontal overflow. Dark mode followed the browser preference and the manual text size persisted on navigation.
- Changing branding produced a new article image URL. Login and preview pages had no card. The private health report highlighted the seeded missing abstract and simulated title difference. Public page inspection returned findings and the page CSV downloaded.
- Both article and announcement RSS and Atom feeds opened with the newest item first and respected a one-item limit. A future publication and a large file-only metric were absent from the ranking.
- With stored sample counts, the homepage showed dated Crossref totals. With Citation Review enabled, approving and withdrawing one simulated match changed its approved count from 0 to 1 to 0 while the 974 views stayed constant. The public citation followed the same decisions.
- Comments started paused. A reader’s paragraph note stayed out of the signed-out page until an editor approved it. An ordinary reader and a guest could not see any of the four staff dashboards.

## Still open

The isolated tests used prepared editor enrollments and simulated provider data. They do not cover manual authenticator setup or recovery, real OpenAlex, Crossref or DOI responses, scheduler operation over successive days, or hosting-specific caches. Review privacy, access and code personally. Check other environments before widening compatibility. The test setup printed PHP deprecation notices in two OJS core email-template classes during journal creation. The plugin checks above completed.

[Review steps](review.md) · [Reproduce the checks](review.md#reproduce-the-package-checks) · [Test Gallery instructions](../README.md#test-through-the-ojs-plugin-gallery)
