"""Check current distribution archives without executing their contents."""
import hashlib
import re
import tarfile
import xml.etree.ElementTree as ET
from pathlib import Path

root = Path(__file__).resolve().parents[1]
dist = root / "downloads"
manifest = (dist / "SHA256SUMS").read_text().splitlines()
index = (root / "README.md").read_text(encoding="utf8")
versions = sorted(root.glob("*/version.xml"))
assert len(versions) == 8
for version in versions:
    plugin = version.parent
    slug = plugin.name
    xml = ET.parse(version)
    assert xml.findtext("application") == slug
    assert xml.findtext("type") == "plugins.generic"
    package = dist / f"{slug}-{xml.findtext('release')}.tar.gz"
    assert package.name in index
    assert f"{hashlib.sha256(package.read_bytes()).hexdigest()}  {package.name}" in manifest
    with tarfile.open(package) as archive:
        names = set()
        for entry in archive:
            parts = entry.name.split("/")
            assert parts[0] == slug and ".." not in parts
            assert not {".git", "tests", "node_modules", "config.inc.php"}.intersection(parts)
            if entry.isdir():
                continue
            assert entry.isfile() and entry.name not in names
            names.add(entry.name)
            assert archive.extractfile(entry).read() == (root / entry.name).read_bytes().replace(b"\r\n", b"\n")
        assert names == {f.relative_to(root).as_posix() for f in plugin.rglob("*") if f.is_file()}
        for required in ["README.md", "version.xml", "LICENSE", xml.findtext("class") + ".php"]:
            assert f"{slug}/{required}" in names
    locale = plugin / "locale/en/locale.po"
    if locale.exists():
        labels = set(re.findall(r'^msgid "(.+)"$', locale.read_text(encoding="utf8"), re.M))
        for path in plugin.rglob("*"):
            if path.suffix in {".php", ".tpl"}:
                keys = re.findall(r"plugins\.generic\." + slug + r"\.[a-zA-Z0-9_.]+", path.read_text(encoding="utf8"))
                assert not set(keys) - labels, (path, set(keys) - labels)
    print(f"ok  {package.name}")
