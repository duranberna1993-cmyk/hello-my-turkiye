# G16-A page content (draft)

These are page-body contents for WordPress Pages, not plugin code. Keep the existing site header/footer and apply the same shortcode in both translations.

## Turkish page body (existing page 9229)

```html
<!-- wp:html -->
<main class="hmt-claim-page">
  <div class="hmt-claim-page__intro">
    <p class="hmt-claim-page__eyebrow">HELLO MY TÜRKİYE / İŞLETME YETKİSİ</p>
    <h1>İşletmeni Sahiplen</h1>
    <p>Rehberimizde yer alan işletmenin sahibi veya yetkili temsilcisiysen, işletme yönetim yetkisi için ücretsiz ve güvenli bir başvuru yapabilirsin. Başvurular yönetici tarafından incelenir.</p>
    <p class="hmt-claim-page__links"><a href="{{business_directory_url}}">İşletme Rehberi</a> · <a href="{{business_signin_url}}">İşletme Girişi</a></p>
  </div>
  [hmt_claim_listing_form]
</main>
<!-- /wp:html -->
```

## English page body (new Polylang translation)

```html
<!-- wp:html -->
<main class="hmt-claim-page">
  <div class="hmt-claim-page__intro">
    <p class="hmt-claim-page__eyebrow">HELLO MY TÜRKİYE / BUSINESS ACCESS</p>
    <h1>Claim Your Business</h1>
    <p>If you own or are authorized to represent a business in our directory, submit a free and secure request for management access. Every request is reviewed by an administrator.</p>
    <p class="hmt-claim-page__links"><a href="{{business_directory_url}}">Business Directory</a> · <a href="{{business_signin_url}}">Business Sign In</a></p>
  </div>
  [hmt_claim_listing_form]
</main>
<!-- /wp:html -->
```

### Important

`{{business_directory_url}}` and `{{business_signin_url}}` are explanatory placeholders, not literal URLs or shortcode variables. Replace them through the WordPress page editor using the actual page picker / Polylang translation selector. Do not hard-code `/hmt-test/` paths. The old page's Zonguldak-only title and Georgia styling should be removed from its body; city and listing details are rendered by the shortcode using the preserved `listing_id` query parameter.

The code block intentionally presents the intended content only. Until the plugin implementation supplies translations and common class-scoped CSS, the EN page is not ready for publication.
