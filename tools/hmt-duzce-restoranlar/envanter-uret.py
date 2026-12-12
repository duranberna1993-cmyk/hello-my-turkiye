#!/usr/bin/env python3
"""Düzce mekanlar envanteri ve Directorist aktarım adayı üretimi.

Girdi: staging WP REST /wp/v2/mekanlar salt okunur yanıtları (kaynak/*.json).
Çıktı: mekanlar-envanter.json, aktarim-adayi.json ve stdout özeti.

Hiçbir alan uydurulmaz: REST'te bulunmayan ilçe, adres, telefon, kategori ve
fotoğraf alanları null bırakılır ve engel olarak işaretlenir.
"""
import html
import json
import re
import sys
from collections import Counter, defaultdict
from pathlib import Path

BASE = Path(__file__).resolve().parent
SRC = BASE / "kaynak"

TR_MAP = str.maketrans({
    "Ç": "c", "ç": "c", "Ğ": "g", "ğ": "g", "İ": "i", "I": "i", "ı": "i",
    "Ö": "o", "ö": "o", "Ş": "s", "ş": "s", "Ü": "u", "ü": "u", "â": "a", "î": "i", "û": "u",
})

PLACE_SUFFIXES = [
    "duzce", "akcakoca", "cilimli", "golyaka", "kaynasli", "yigilca", "cumayeri",
    "gumusova", "konuralp", "beykoy", "efteni", "karacali", "merkez", "sapak",
]

OTHER_PROVINCE_HINTS = [
    "bolu", "mengen", "akcaabat", "gaziantep", "hatay", "izmir", "tarsus", "adana",
    "bafra", "konya", "mardin", "trabzon", "samsun", "kocaeli", "sakarya", "istanbul",
    "ankara", "bursa", "antalya", "erzurum", "diyarbakir", "kayseri", "malatya",
]


def norm(text):
    text = (text or "").translate(TR_MAP).lower()
    text = text.replace("&", " ve ")
    text = re.sub(r"[^a-z0-9\s]", " ", text)
    return re.sub(r"\s+", " ", text).strip()


def strip_place(text):
    words = norm(text).split()
    while words and words[-1] in PLACE_SUFFIXES:
        words.pop()
    return " ".join(words)


def load_records():
    rows = []
    for page in sorted(SRC.glob("mekanlar-sayfa-*.json")):
        data = json.loads(page.read_text(encoding="utf-8"))
        for item in data:
            rows.append({
                "legacy_id": int(item["id"]),
                "slug": item["slug"],
                "title": re.sub(r"\s+", " ", html.unescape(item["title"]["rendered"])).strip(),
                "link": item["link"],
                "durum": item["status"],
                "tarih": item["date"],
                "featured_media": int(item.get("featured_media") or 0),
                "kaynak_sayfa": int(page.stem.split("-")[-1]),
            })
    rows.sort(key=lambda r: r["legacy_id"])
    return rows


def assign_blocks(rows):
    block = 0
    prev_id = None
    prev_minute = None
    for row in rows:
        minute = row["tarih"][:16]
        if prev_id is None or row["legacy_id"] - prev_id > 1 or minute != prev_minute:
            block += 1
        row["veri_blogu"] = "B%02d" % block
        prev_id = row["legacy_id"]
        prev_minute = minute
    return rows


def analyze(rows):
    by_norm = defaultdict(list)
    by_stripped = defaultdict(list)
    for row in rows:
        row["_norm"] = norm(row["title"])
        row["_stripped"] = strip_place(row["title"])
        by_norm[row["_norm"]].append(row)
        by_stripped[row["_stripped"]].append(row)

    for row in rows:
        row["mukerrer_aday"] = len(by_norm[row["_norm"]]) > 1
        row["yer_eki_sonrasi_ortak"] = (
            not row["mukerrer_aday"] and len(by_stripped[row["_stripped"]]) > 1
        )
        row["baska_il_adi_suphesi"] = any(
            hint in row["_norm"].split() for hint in OTHER_PROVINCE_HINTS
        )
    return rows, by_norm, by_stripped


def block_summary(rows):
    out = {}
    for row in rows:
        b = out.setdefault(row["veri_blogu"], {
            "kayit": 0, "id_araligi": [row["legacy_id"], row["legacy_id"]],
            "tarih": row["tarih"], "kalip_sayaci": Counter(),
        })
        b["kayit"] += 1
        b["id_araligi"][1] = row["legacy_id"]
        b["kalip_sayaci"][" ".join(row["_norm"].split()[-2:])] += 1
    for b in out.values():
        b["farkli_kalip"] = len(b["kalip_sayaci"])
        b["en_sik_kaliplar"] = b["kalip_sayaci"].most_common(5)
        del b["kalip_sayaci"]
    return out


def main():
    rows = assign_blocks(load_records())
    if not rows:
        sys.exit("kaynak/*.json bulunamadı")
    rows, by_norm, by_stripped = analyze(rows)
    blocks = block_summary(rows)

    envanter = {
        "sema": "hmt-mekanlar-envanter-v1",
        "kaynak": "staging WP REST /wp/v2/mekanlar (salt okunur)",
        "tarih": "2026-12-12",
        "toplam": len(rows),
        "not": "Adres, telefon, ilçe, kategori ve fotoğraf REST yanıtında yoktur; SQL dışa aktarımı gerekir.",
        "bloklar": blocks,
        "kayitlar": [{
            "legacy_id": r["legacy_id"], "slug": r["slug"], "title": r["title"],
            "link": r["link"], "durum": r["durum"], "tarih": r["tarih"],
            "featured_media": r["featured_media"], "kaynak_sayfa": r["kaynak_sayfa"],
            "veri_blogu": r["veri_blogu"], "mukerrer_aday": r["mukerrer_aday"],
            "yer_eki_sonrasi_ortak": r["yer_eki_sonrasi_ortak"],
            "baska_il_adi_suphesi": r["baska_il_adi_suphesi"],
            "dogrulama": "bekliyor",
        } for r in rows],
    }
    (BASE / "mekanlar-envanter.json").write_text(
        json.dumps(envanter, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")

    aday = {
        "sema": "hmt-duzce-restoranlar-aktarim-adayi-v1",
        "durum": "ADAY — doğrulanmadan uygulanmayacak",
        "tarih": "2026-12-12",
        "hedef": {
            "post_type": "at_biz_dir",
            "post_status": "draft",
            "dil": "tr",
            "konum_taksonomisi": "at_biz_dir-location",
            "kategori_taksonomisi": "at_biz_dir-category",
            "il_term_slug": "duzce",
            "kategori_term_slug": "restoranlar",
            "yasak_meta": "_hmt_listing_translation_source",
        },
        "kurallar": [
            "Mükerrer işletme oluşturulmaz; ad + ilçe + adres eşleşen kayıtlar birleştirilir.",
            "Eski mekanlar post ID'si legacy_id olarak taşınır; slug korunur.",
            "Başka illerin işletmeleri Düzce'ye taşınmaz.",
            "Sponsor veya önerilen statü atanmaz; ticari_statü her kayıtta 'yok'.",
            "Kapanmış işletmeler aktif gösterilmez; doğrulanana kadar taslak kalır.",
            "Puan, yorum, fiyat ve çalışma saati yazılmaz.",
            "TR ve EN aynı at_biz_dir kaydından beslenir; çeviri kaynağı meta'sı eklenmez.",
        ],
        "kayitlar": [{
            "legacy_id": r["legacy_id"],
            "baslik": r["title"],
            "slug": r["slug"],
            "legacy_link": r["link"],
            "veri_blogu": r["veri_blogu"],
            "mukerrer_aday": r["mukerrer_aday"],
            "yer_eki_sonrasi_ortak": r["yer_eki_sonrasi_ortak"],
            "baska_il_adi_suphesi": r["baska_il_adi_suphesi"],
            "directorist_hedef": {
                "post_type": "at_biz_dir",
                "post_status": "draft",
                "post_title": r["title"],
                "post_name": r["slug"],
                "konum_il": "duzce",
                "konum_ilce": None,
                "kategori": None,
                "adres": None,
                "telefon": None,
                "foto_medya_idleri": [],
                "ticari_statü": "yok",
            },
            "engel": ["ilce", "adres", "telefon", "kategori", "fotograf"],
        } for r in rows],
    }
    (BASE / "aktarim-adayi.json").write_text(
        json.dumps(aday, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")

    print("toplam kayit:", len(rows))
    print("id araligi: %d-%d" % (rows[0]["legacy_id"], rows[-1]["legacy_id"]))
    print("featured_media dolu:", sum(1 for r in rows if r["featured_media"]))
    print("blok sayisi:", len(blocks))
    for name in sorted(blocks):
        b = blocks[name]
        print("  %s id %d-%d kayit=%d farkli_kalip=%d en_sik=%s" % (
            name, b["id_araligi"][0], b["id_araligi"][1], b["kayit"],
            b["farkli_kalip"], b["en_sik_kaliplar"][:3]))
    tam = {k: v for k, v in by_norm.items() if len(v) > 1}
    print("tam ad mukerrer gruplari:", len(tam))
    for k, v in tam.items():
        print("  %s -> %s" % (k, [r["legacy_id"] for r in v]))
    ortak = {k: v for k, v in by_stripped.items() if len(v) > 1}
    print("yer eki sonrasi ortak gruplar:", len(ortak))
    for k, v in list(ortak.items())[:40]:
        print("  %s -> %s" % (k, [r["legacy_id"] for r in v]))
    print("baska il adi suphesi:", sum(1 for r in rows if r["baska_il_adi_suphesi"]))
    for r in rows:
        if r["baska_il_adi_suphesi"]:
            print("  %d %s" % (r["legacy_id"], r["title"]))


if __name__ == "__main__":
    main()
