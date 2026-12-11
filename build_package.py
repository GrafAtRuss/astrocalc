#!/usr/bin/env python3
"""Build pkg_astrocalc-1.8.0-j4-j6.zip."""

from pathlib import Path
import zipfile

ROOT = Path(__file__).resolve().parent
VERSION = "1.8.0"
DIST = ROOT / "dist"
SKIP = {".DS_Store"}


def zip_tree(src: Path, dest: Path) -> None:
    with zipfile.ZipFile(dest, "w", compression=zipfile.ZIP_DEFLATED) as archive:
        for path in sorted(src.rglob("*")):
            if not path.is_file() or path.name in SKIP or "__pycache__" in path.parts:
                continue
            archive.write(path, path.relative_to(src).as_posix())


def main() -> None:
    DIST.mkdir(parents=True, exist_ok=True)
    com = DIST / "com_astrocalc.zip"
    plg = DIST / "plg_webservices_astrocalc.zip"
    pkg = DIST / f"pkg_astrocalc-{VERSION}-j4-j6.zip"
    zip_tree(ROOT / "com_astrocalc", com)
    zip_tree(ROOT / "plg_webservices_astrocalc", plg)

    with zipfile.ZipFile(pkg, "w", compression=zipfile.ZIP_DEFLATED) as archive:
        archive.write(ROOT / "pkg_astrocalc.xml", "pkg_astrocalc.xml")
        archive.write(ROOT / "script.php", "script.php")
        archive.write(ROOT / "LICENSE.txt", "LICENSE.txt")
        archive.write(com, "packages/com_astrocalc.zip")
        archive.write(plg, "packages/plg_webservices_astrocalc.zip")

    print(pkg, pkg.stat().st_size)


if __name__ == "__main__":
    main()
