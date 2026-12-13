<?php
if (!defined('ABSPATH')) exit;
return json_decode(<<<'JSON'
{
  "observations": {
    "tr": {
      "status": 200,
      "final_url": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry",
      "province": "zonguldak",
      "topic": "dentistry",
      "lang": "tr",
      "body_verified": true,
      "hero_url": "https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg"
    },
    "en": {
      "status": 200,
      "final_url": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry",
      "province": "zonguldak",
      "topic": "dentistry",
      "lang": "en",
      "body_verified": true,
      "hero_url": "https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg"
    }
  },
  "evidence": {
    "tr": {
      "purpose": "offline_review",
      "html_sha256": "c31ee0847856a88870d4bba5e88b41588fbf999aa67d26c7104b5bb1b483d636",
      "hero_sha256": "8c0b655155c3dd3e7c1782dbdf4487d95ee3712bc0991bc99e025afe77ebbd49",
      "schema_sha256": {
        "rank": "5e196572f1fa759d0b01629d7dd68458a222fae19f3418f8810e1a8f27f96372",
        "think": "294305b79b875008737da19a8438322ac76400ae4398dcc79a73bb446b284b98",
        "legacy": "c459b72e06eb19e7872fd98f1c85a36c350e426d5621a37574549e91fba15237"
      }
    },
    "en": {
      "purpose": "offline_review",
      "html_sha256": "43721f361228150235040779d9e37bcb01bdb3fb8379ba89c8a0a8816f38416a",
      "hero_sha256": "38622546cb002a2a37da24d8821508067d9371b735276ed07f2a9e3c91193f89",
      "schema_sha256": {
        "rank": "200d21600094d30e37fc0b291546f182584e533e2bcb68c339d7c9cc395311f2",
        "think": "d28dbc0050a6facb38f4228cb360a9d9285692a69aec5bd50a593251108d04d9"
      }
    }
  }
}
JSON
, true);
