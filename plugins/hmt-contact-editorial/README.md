HMT İletişim — Merkezi Tasarım ve SEO 1.0.1

Scope: only the published TR Contact page #1202 (/hmt-test/iletisim/).
On activation: backup original content to option hmt_contact_original_content_1202, replace page content in WordPress with the packaged assets/contact-page.html, set Rank Math title, description and focus keyphrase and ThinkRank focus fields.
The form shortcode [contact-form-7 id="3dcb2cb" title="İletişim formu 1"] is preserved verbatim; no form settings, mail transport, SMTP or recipient addresses are modified.
CSS asset uses scoped .hmt-contact-v2, Tienne serif heading fallbacks, parchment, burgundy, ornamental graphic motifs and responsive layouts.
Directorist: links to verified existing pages /hmt-test/listeleme-ekle/ and /hmt-test/isletme-sahiplen-basvuru/. No new listings or integration hooks.
Rank Math: page-specific title, meta description, focus keyword; noindex state of the staging/test area is left unchanged.
Does not modify any other page, menu, plugin configuration, city or topic. Does not edit English contact page.
Rollback: WP revisions or option hmt_contact_original_content_1202; deactivate plugin to remove stylesheet and runtime SEO filters (content persists until restored).

1.0.1: scope-specific wp_head correction for stale normal meta description from second SEO layer. OG and Rank Math kept.

## v1.0.2 — Zonguldak özel üst ve alt menü
- Yalnızca iletişim sayfasına (#1202) sunucu üzerinden aynı HMT özel üst/alt gezinme eklenir.
- Zonguldak referansındaki menü etiketleri, görsel düzen, footer, mobil açılır menü ve arama formu korunur.
- Dil seçici doğru TR ve EN İletişim sayfasına yönelir.
- Astra varsayılan header ve footer sadece bu sayfada gizlenerek çift görünüm önlenir.
- Contact Form 7 kısa kodu, sayfa içeriği ve mevcut SEO alanları değiştirilmez.
- Sürüm değişikliği yalnızca stil ve gezinme şablonlarındadır.
