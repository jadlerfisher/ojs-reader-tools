"""Check Gallery metadata, upload contents and English translation keys."""
import argparse
import hashlib
import urllib.request
import re
import tarfile
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
NS = "{http://pkp.sfu.ca}"
PRODUCTS = {
    "citationReview", "passageDiscussion", "issueSideMenu", "socialPreviewCards",
    "publicationHealthCheck", "readingAppearance", "enhancedJournalFeeds", "mostReadArticles",
}


def verify(plugin, online=False):
    slug = plugin.attrib["product"]
    release = plugin.find(NS + "release")
    version = release.attrib["version"]
    package = ROOT / "downloads" / f"{slug}-{version}.tar.gz"
    data = package.read_bytes()
    assert len(plugin.findall(NS + "release")) == 1
    assert plugin.attrib["category"] == "generic"
    assert re.fullmatch(r"[0-9]+(?:\.[0-9]+){3}", version)
    url = release.findtext(NS + "package")
    base = "https://raw.githubusercontent.com/jadlerfisher/ojs-reader-tools/"
    assert url.startswith(base)
    commit = url[len(base):].split("/")[0]
    assert re.fullmatch("[a-f0-9]{40}", commit)
    assert url == base + commit + "/downloads/" + package.name
    assert plugin.findtext(NS + "homepage") == (
        f"https://github.com/jadlerfisher/ojs-reader-tools/tree/{commit}/{slug}"
    )
    assert plugin.findtext(NS + "name") == (ROOT / slug / "README.md").read_text(
        encoding="utf8"
    ).splitlines()[0].removeprefix("# ")
    assert plugin.findtext(NS + "maintainer/" + NS + "email")
    assert [(c.get("application"), v.text) for c in release.findall(NS + "compatibility")
            for v in c.findall(NS + "version")] == [("ojs2", "3.5.0.7")]
    if online:
        with urllib.request.urlopen(url, timeout=30) as response:
            assert response.read() == data, "Public archive differs: " + slug
    # PKP requires the MD5 field in plugins.xml. Also check the SHA-256 manifest.
    assert hashlib.md5(data).hexdigest() == release.attrib["md5"]
    digest = hashlib.sha256(data).hexdigest()
    manifest = (package.parent / "SHA256SUMS").read_text().splitlines()
    assert f"{digest}  {package.name}" in manifest

    sources = {}
    with tarfile.open(package) as archive:
        for item in archive:
            parts = item.name.split("/")
            assert parts[0] == slug and ".." not in parts
            assert not {".git", "tests", "demos", "node_modules"}.intersection(parts)
            if item.isdir():
                continue
            assert item.isfile() and item.name not in sources
            content = archive.extractfile(item).read()
            assert content == (ROOT / item.name).read_bytes().replace(b"\r\n", b"\n")
            sources[item.name] = content
    assert f"{slug}/LICENSE" in sources
    meta = ET.fromstring(sources[f"{slug}/version.xml"])
    assert meta.findtext("release") == version
    assert meta.findtext("application") == slug

    locale = sources[f"{slug}/locale/en/locale.po"].decode()
    labels = re.findall(r'^msgid "(.+)"$', locale, re.M)
    assert len(labels) == len(set(labels))
    code = "\n".join(
        content.decode() for path, content in sources.items()
        if path.endswith((".php", ".tpl", ".js"))
    )
    used = set(re.findall(r"plugins\.generic\." + slug + r"\.[A-Za-z0-9_.]+", code))
    assert not used.difference(labels), used.difference(labels)
    # OJS reserves count for plural forms. A simple label must use a different name.
    assert not re.search(r"\{translate [^}]* count=", code)
    print(f"{slug} {version} passed with {len(sources)} files and {len(labels)} labels")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--online", action="store_true", help="compare public downloads byte for byte")
    args = parser.parse_args()
    catalog = ET.parse(ROOT / "gallery.xml").getroot()
    assert {node.attrib["product"] for node in catalog} == PRODUCTS
    assert len(catalog) == len(PRODUCTS)
    for entry in catalog:
        verify(entry, args.online)
