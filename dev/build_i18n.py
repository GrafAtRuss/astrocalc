#!/usr/bin/env python3
import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent
sys.path.insert(0, str(ROOT))
from i18n_data import CELLS, HORO, INI, LINES, SIGNS
from i18n_ui import BE, RU, UK

LANGS = ("ru", "uk", "be", "en")
INI_TAGS = {"en": "en-GB", "ru": "ru-RU", "uk": "uk-UA", "be": "be-BY"}
PACKS = {"en": INI["en"], "ru": RU, "uk": UK, "be": BE}


def check():
    keys = set(INI["en"])
    for code, pack in PACKS.items():
        missing = keys - set(pack)
        extra = set(pack) - keys
        if missing or extra:
            raise SystemExit(f"{code} ini mismatch missing={sorted(missing)} extra={sorted(extra)}")
    for bucket in (LINES, SIGNS):
        for key, row in bucket.items():
            if set(row) != set(LANGS):
                raise SystemExit(f"{key} langs {set(row)}")
    for number, cell in CELLS.items():
        for level, row in cell.items():
            if set(row) != set(LANGS):
                raise SystemExit(f"cell {number} {level}")
    for sign, spans in HORO.items():
        for span, row in spans.items():
            if set(row) != set(LANGS):
                raise SystemExit(f"horo {sign} {span}")


def ini_text(pack, sys_only=False):
    sys_keys = {
        "COM_ASTROCALC",
        "COM_ASTROCALC_XML_DESCRIPTION",
        "COM_ASTROCALC_DASHBOARD",
        "COM_ASTROCALC_SETTINGS",
        "COM_ASTROCALC_APITEST",
        "COM_ASTROCALC_GUIDE",
        "COM_ASTROCALC_ACCESS",
    }
    lines = []
    for key, value in pack.items():
        if sys_only and key not in sys_keys:
            continue
        value = value.replace('"', '\\"')
        lines.append(f'{key}="{value}"')
    return "\n".join(lines) + "\n"


def main():
    check()
    payload = {"lines": LINES, "signs": SIGNS, "cells": CELLS, "horoscope": HORO}
    out = ROOT.parent / "com_astrocalc" / "admin" / "src" / "Helper" / "texts.json"
    out.write_text(json.dumps(payload, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    lang_root = ROOT.parent / "com_astrocalc" / "admin" / "language"
    for code, pack in PACKS.items():
        folder = lang_root / INI_TAGS[code]
        folder.mkdir(parents=True, exist_ok=True)
        (folder / "com_astrocalc.ini").write_text(ini_text(pack), encoding="utf-8")
        (folder / "com_astrocalc.sys.ini").write_text(ini_text(pack, True), encoding="utf-8")
    print(out, out.stat().st_size)


if __name__ == "__main__":
    main()
