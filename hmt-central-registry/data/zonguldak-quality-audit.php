<?php

if (!defined('ABSPATH')) {
    exit;
}

return json_decode(<<<'HMT_ZONGULDAK_QA'
{
  "schema": 1,
  "base": "https://hellomyturkiye.com/hmt-test/",
  "started_utc": "2026-11-25T05:35:54.317411+00:00",
  "pages": [
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "glyph_fallback",
        "repeated_body_description",
        "unverified:topic_focus_keywords"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=places",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "initial_dom_change"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=holiday_planner",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "transient_503"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=events",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "initial_dom_change"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=restaurants",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "repeated_card",
        "fixed:duplicate_description",
        "tested:district_filters"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=accommodation",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "repeated_card",
        "transient_503",
        "fixed:duplicate_description"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=beaches",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "fixed:duplicate_description"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=transport",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=history",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=shopping",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "repeated_card",
        "transient_503"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=education",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=medical",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "repeated_card"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=pharmacies",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_card"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=private_clinics",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_card"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_card",
        "transient_503"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=psychology",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_card"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=opticians",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_card"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=hearing_aids",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_card"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=economy",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "css_font_mismatch",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "repeated_card",
        "transient_503"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=municipality",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "css_font_mismatch",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=sports",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "css_font_mismatch",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "fixed:broken_anchors"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=about",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "fixed:broken_anchors"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=health",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:twitter:title",
        "glyph_fallback",
        "fixed:health_topic_seo_routing"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language",
        "unverified:topic_focus_keywords",
        "fixed:broken_anchors",
        "fixed:duplicate_description"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=places",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=holiday_planner",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "planner_controls_missing",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=events",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=restaurants",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=accommodation",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=beaches",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=transport",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=history",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=shopping",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=education",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=medical",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=pharmacies",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language",
        "transient_503"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=private_clinics",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language",
        "transient_503"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=psychology",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=opticians",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=hearing_aids",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=economy",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "repeated_heading",
        "repeated_body_description",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=municipality",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=sports",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=about",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language"
      ]
    },
    {
      "url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=health",
      "http": 200,
      "noindex": true,
      "central_typography": true,
      "observations": [
        "tested:chromium_1440_768_390_320",
        "hidden_h1",
        "multiple:og:title",
        "multiple:og:description",
        "multiple:twitter:title",
        "glyph_fallback",
        "consent_language",
        "fixed:health_topic_seo_routing"
      ]
    }
  ]
}
HMT_ZONGULDAK_QA
, true);
