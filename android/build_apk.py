#!/usr/bin/env python3
"""Compile a sideload APK. Same signing key is kept in astrocalc.keystore."""
import os
import shutil
import subprocess
import zipfile
from pathlib import Path

from PIL import Image, ImageDraw

ROOT = Path(__file__).resolve().parent
SDK = Path(os.environ.get("ANDROID_HOME", "/tmp/android-sdk"))
BT = SDK / "build-tools" / "34.0.0"
JAR = SDK / "platforms" / "android-34" / "android.jar"
OUT = ROOT.parent / "dist" / "astrocalc-1.4.0.apk"
KEY = ROOT / "astrocalc.keystore"


def run(cmd):
    subprocess.run(cmd, check=True)


def icon():
    path = ROOT / "res" / "mipmap-hdpi" / "ic_launcher.png"
    path.parent.mkdir(parents=True, exist_ok=True)
    image = Image.new("RGBA", (192, 192), (16, 20, 16, 255))
    draw = ImageDraw.Draw(image)
    draw.ellipse((16, 16, 176, 176), fill=(224, 177, 90, 255))
    draw.polygon([(96, 36), (112, 84), (164, 90), (124, 122), (138, 172), (96, 144), (54, 172), (68, 122), (28, 90), (80, 84)], fill=(16, 20, 16, 255))
    image.save(path)


def main():
    icon()
    if not KEY.exists():
        run([
            "keytool", "-genkeypair", "-keystore", str(KEY),
            "-storepass", "astrocalc", "-keypass", "astrocalc",
            "-alias", "astrocalc", "-keyalg", "RSA", "-keysize", "2048",
            "-validity", "10000", "-dname", "CN=Ermakov Alexey, O=Astrocalc, C=US",
        ])
    work = Path("/tmp/astrocalc-apk")
    if work.exists():
        shutil.rmtree(work)
    classes = work / "classes"
    flats = work / "flats"
    classes.mkdir(parents=True)
    flats.mkdir()
    sources = list((ROOT / "src").rglob("*.java"))
    run(["javac", "--release", "8", "-classpath", str(JAR), "-d", str(classes), *map(str, sources)])
    class_files = [str(path) for path in classes.rglob("*.class")]
    run([str(BT / "d8"), "--min-api", "24", "--lib", str(JAR), "--output", str(work), *class_files])
    res_files = [str(path) for path in (ROOT / "res").rglob("*") if path.is_file()]
    run([str(BT / "aapt2"), "compile", "-o", str(flats), *res_files])
    linked = work / "linked.apk"
    run([
        str(BT / "aapt2"), "link", "-o", str(linked), "-I", str(JAR),
        "--manifest", str(ROOT / "AndroidManifest.xml"),
        "--auto-add-overlay", *[str(path) for path in flats.glob("*.flat")],
    ])
    packed = work / "packed.apk"
    shutil.copy(linked, packed)
    with zipfile.ZipFile(packed, "a") as archive:
        archive.write(work / "classes.dex", "classes.dex")
        www = ROOT / "www"
        for path in www.rglob("*"):
            if path.is_file():
                archive.write(path, "assets/www/" + path.relative_to(www).as_posix())
    aligned = work / "aligned.apk"
    run([str(BT / "zipalign"), "-f", "-p", "4", str(packed), str(aligned)])
    OUT.parent.mkdir(parents=True, exist_ok=True)
    if OUT.exists():
        OUT.unlink()
    run([
        str(BT / "apksigner"), "sign", "--ks", str(KEY),
        "--ks-pass", "pass:astrocalc", "--key-pass", "pass:astrocalc",
        "--out", str(OUT), str(aligned),
    ])
    run([str(BT / "apksigner"), "verify", "--verbose", str(OUT)])
    print(OUT, OUT.stat().st_size)


if __name__ == "__main__":
    main()
