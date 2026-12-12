#!/usr/bin/env python3
"""Düzce Restoranlar: duzce_text_match_review kayıtlarından aktarım adayı seçer.

Envanter kimlik ve kapı verir; adres, telefon, ilçe, kategori ve fotoğraf export-legacy.php
çıktısından okunur. --export verilmezse eksik alanlar null kalır ve satırlar hold edilir.
"""
import argparse
import html
import json
import re
import unicodedata
from pathlib import Path

TOPIC = "restaurants"
DISTRICTS = {
    "merkez": "Merkez", "akcakoca": "Akçakoca", "golyaka": "Gölyaka", "kaynasli": "Kaynaşlı",
    "yigilca": "Yığılca", "cumayeri": "Cumayeri", "cilimli": "Çilimli", "gumusova": "Gümüşova",
}
OTHER_PROVINCE_HINTS = ["gaziantep", "bolu", "mengen", "hatay", "adana", "bafra", "izmir",
                        "akcaabat", "istanbul"]


def norm(value):
    text = unicodedata.normalize("NFKD", str(value or ""))
    text = "".join(ch for ch in text if not unicodedata.combining(ch))
    return re.sub(r"\s+", " ", text.replace("ı", "i").lower()).strip()


def district_key(text):
    normalized = norm(text)
    for key, label in DISTRICTS.items():
        if re.search(r"\b" + key + r"\b", normalized):
            return key, label
    return None, None


def facts_of(record):
    out = {}
    for key, value in (record.get("facts") or {}).items():
        values = [v for v in (value if isinstance(value, list) else [value]) if str(v).strip()]
        if values:
            out[key.lower()] = values[0]
    return out


def pick(facts, *keys):
    for key in keys:
        for prefix in ("", "_", "hmt_", "_hmt_"):
            value = facts.get(prefix + key)
            if value and not str(value).startswith("field_"):
                return str(value).strip()
    return None


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--envanter", required=True)
    ap.add_argument("--export", default="")
    ap.add_argument("--limit", type=int, default=50)
    ap.add_argument("--out-secim", required=True)
    ap.add_argument("--out-rows", required=True)
    args = ap.parse_args()

    inventory = json.loads(Path(args.envanter).read_text(encoding="utf-8"))
    all_rows = inventory["restaurants"]
    for row in all_rows:
        row["title"] = html.unescape(str(row.get("title") or ""))
    pool = [r for r in all_rows if r.get("state") == "duzce_text_match_review"]

    exported = {}
    if args.export:
        data = json.loads(Path(args.export).read_text(encoding="utf-8"))
        for record in data.get("legacy_records", []):
            exported[int(record["post"]["ID"])] = record

    title_index = {}
    for row in all_rows:
        title_index.setdefault(norm(row.get("title")), []).append(int(row["legacy_id"]))

    candidates = []
    for row in pool:
        legacy_id = int(row["legacy_id"])
        record = exported.get(legacy_id)
        facts = facts_of(record) if record else {}
        address = pick(facts, "adres", "address")
        phone = pick(facts, "telefon", "tel", "phone")
        district_raw = pick(facts, "ilce", "district")
        dkey, dlabel = district_key(district_raw) if district_raw else (None, None)
        category = pick(facts, "kategori", "category")
        media = pick(facts, "_thumbnail_id", "mekan_fotografi", "fotograf", "gorsel", "foto")
        if media and not media.isdigit():
            media = None
        if not media and record and record.get("attachments"):
            media = str(record["attachments"][0].get("ID") or "").strip() or None
        hints = [h for h in OTHER_PROVINCE_HINTS if h in norm(row.get("title"))]
        missing = [name for name, value in (("ilce", dkey), ("adres", address),
                                            ("telefon", phone)) if not value]
        aliases = [x for x in title_index.get(norm(row.get("title")), []) if x != legacy_id]
        candidates.append({
            "legacy_id": legacy_id,
            "title": row.get("title"),
            "legacy_slug": row.get("slug"),
            "state": row.get("state"),
            "old_address_audit": row.get("old_address_audit"),
            "district": dkey,
            "locality": dlabel,
            "ilce_eski": district_raw,
            "kategori": category,
            "address": address,
            "phone": phone,
            "media_id_candidate": media,
            "possible_legacy_aliases": aliases,
            "other_province_name_hint": hints,
            "missing": missing,
            "has_photo": bool(media),
        })

    def rank(c):
        return (0 if c["has_photo"] else 1,
                0 if not c["other_province_name_hint"] else 1,
                0 if not c["possible_legacy_aliases"] else 1,
                c["legacy_id"])

    def clean(c):
        return not (c["missing"] or c["other_province_name_hint"] or c["possible_legacy_aliases"])

    groups = {}
    for item in candidates:
        groups.setdefault(item["district"] or "", []).append(item)
    for group in groups.values():
        group.sort(key=rank)

    selected = []
    keys = sorted(k for k in groups if k)
    for want_clean in (True, False):
        while len(selected) < args.limit:
            progressed = False
            for key in keys:
                group = groups[key]
                idx = next((i for i, c in enumerate(group) if clean(c) == want_clean), None)
                if idx is None:
                    continue
                selected.append(group.pop(idx))
                progressed = True
                if len(selected) >= args.limit:
                    break
            if not progressed:
                break

    rows = []
    for item in selected:
        notes = []
        if not item["district"] and item["ilce_eski"]:
            notes.append("İlçe sekiz ilçe dışında: %s — eşleme kararı gerekir" % item["ilce_eski"])
        if item["missing"]:
            notes.append("Eksik: " + ", ".join(item["missing"]))
        if item["other_province_name_hint"]:
            notes.append("Başlıkta başka il adı: " + ", ".join(item["other_province_name_hint"]))
        if item["possible_legacy_aliases"]:
            notes.append("Olası eski kimlik eşleşmesi: " + ", ".join(str(x) for x in item["possible_legacy_aliases"]))
        rows.append({
            "sid": "81-%s-legacy-%d" % (TOPIC, item["legacy_id"]),
            "legacy_id": item["legacy_id"],
            "title": item["title"],
            "district": item["district"],
            "locality": item["locality"],
            "address": item["address"],
            "phone": item["phone"],
            "media_id_candidate": item["media_id_candidate"],
            "slug": "hmt-duzce-%s-%d" % (TOPIC, item["legacy_id"]),
            "source": "legacy_id %d · duzce_text_match_review · %s" % (item["legacy_id"], args.envanter),
            "possible_legacy_aliases": item["possible_legacy_aliases"],
            "review_note": "; ".join(notes) or None,
            "hold": bool(item["missing"] or item["other_province_name_hint"] or item["possible_legacy_aliases"]),
        })

    selection = {
        "city": "duzce",
        "topic": TOPIC,
        "limit": args.limit,
        "pool_state": "duzce_text_match_review",
        "pool_count": len(pool),
        "selected_count": len(selected),
        "export_used": bool(args.export),
        "rule": "1) fotoğrafı olanlar önce 2) ilçeler sırayla, her ilçeden birer 3) başka il adı ve olası eski "
                "kimlik eşleşmesi olmayanlar önce 4) legacy_id artan; ilk N",
        "records": selected,
    }
    out_rows = {
        "city": "duzce",
        "topic": TOPIC,
        "status": "blocked_legacy_export_required_not_installed" if any(r["hold"] for r in rows)
                  else "prepared_for_existing_importer_preflight_not_installed",
        "instructions": "Existing accepted import workflow: resolve actual TR/EN district and category terms, "
                        "check existing identity and source IDs, use basic free listings and reciprocal Polylang pair. "
                        "Preserve old post IDs as source references; no overwrite or deletion. Media IDs are candidates only. "
                        "No web research required for the supplied fields. Held entries remain outside automatic import.",
        "rows": [r for r in rows if not r["hold"]],
        "held_rows": [r for r in rows if r["hold"]],
    }

    Path(args.out_secim).write_text(json.dumps(selection, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
    Path(args.out_rows).write_text(json.dumps(out_rows, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")

    print("havuz:", len(pool), "secilen:", len(selected))
    print("fotoğrafı olan:", sum(1 for c in selected if c["has_photo"]))
    print("ilçesi eşleşmeyen:", sum(1 for c in selected if not c["district"]))
    print("başka il adı şüphesi:", sum(1 for c in selected if c["other_province_name_hint"]))
    print("olası eski kimlik eşleşmesi:", sum(1 for c in selected if c["possible_legacy_aliases"]))
    print("rows:", len(out_rows["rows"]), "held_rows:", len(out_rows["held_rows"]))
    print("id aralığı:", selected[0]["legacy_id"], "-", selected[-1]["legacy_id"])
    print("ilçe dağılımı:", {k: sum(1 for c in selected if c["district"] == k) for k in sorted({c["district"] for c in selected if c["district"]})})


if __name__ == "__main__":
    main()
