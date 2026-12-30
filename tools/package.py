"""Build reproducible, single-directory OJS uploads. Run from a clean checkout."""
import gzip
import hashlib
import io
import tarfile
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
DIST = ROOT / "downloads"
DIST.mkdir(exist_ok=True)
checksums = []
for name in ("citationReview", "issueSideMenu", "passageDiscussion"):
    plugin = ROOT / name
    metadata = ET.parse(plugin / "version.xml")
    assert metadata.findtext("application") == name
    assert metadata.findtext("type") == "plugins.generic"
    assert (plugin / (metadata.findtext("class") + ".php")).is_file()
    assert (plugin / "README.md").is_file()
    package = DIST / f"{name}-{metadata.findtext('release')}.tar.gz"
    with package.open("wb") as out, gzip.GzipFile(fileobj=out, filename="", mode="wb", mtime=0) as gz:
        with tarfile.open(fileobj=gz, mode="w|", format=tarfile.USTAR_FORMAT) as archive:
            for f in [plugin, *sorted(plugin.rglob("*"), key=lambda p: p.as_posix())]:
                if f.is_symlink() or f.name.startswith("."):
                    raise ValueError(f"Unexpected path: {f}")
                info = tarfile.TarInfo(f.relative_to(ROOT).as_posix())
                if f.is_dir():
                    info.type = tarfile.DIRTYPE
                    info.mode = 0o755
                    archive.addfile(info)
                    continue
                if f.suffix not in {".php", ".xml", ".po", ".tpl", ".js", ".css", ".md"} and f.name != "LICENSE":
                    raise ValueError(f"Unexpected file: {f}")
                data = f.read_bytes().replace(b"\r\n", b"\n")
                info.size = len(data)
                info.mode = 0o644
                archive.addfile(info, io.BytesIO(data))
    with tarfile.open(package) as archive:
        assert archive.getmember(f"{name}/version.xml").isfile()
        assert all(item.name.split("/")[0] == name for item in archive)

    print(package.name)
for package in sorted(DIST.glob("*.tar.gz")):
    checksums.append(f"{hashlib.sha256(package.read_bytes()).hexdigest()}  {package.name}\n")
(DIST / "SHA256SUMS").write_text("".join(checksums), encoding="ascii", newline="\n")
