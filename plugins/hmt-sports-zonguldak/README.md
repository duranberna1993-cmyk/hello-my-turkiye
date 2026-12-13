# HMT Zonguldak Spor — Premium Rehber v1.0.2

Scope: only Zonguldak Turkish topic view `?hmt_konu=sports` on page 6984 in `/hmt-test`.

## Changes from 1.0.1
- Club's current legal name standardized to `Zonguldak Spor Futbol Kulübü A.Ş.`, previous registration identified as Zonguldak Kömürspor Sportif Hizmetleri A.Ş. per TFF.
- New Pexels athletics cover image (representative, not falsely attributed to Zonguldak): Bohdan Hyrovych / Pexels, https://www.pexels.com/photo/runner-on-red-track-in-sunny-outdoor-stadium-37718409/ .
- Actual Erdemir indoor sports hall photo used for the new Karadeniz Ereğli facility card: TurkishDustbin / Wikimedia Commons, CC BY-SA 3.0, https://commons.wikimedia.org/wiki/File:Erdemir_Spor_Salonu_i%C3%A7_g%C3%B6r%C3%BCn%C3%BC%C5%9F.jpg . Photo credit, license link and modification notice in card.
- Actual BEUN pool photo uploaded to own WP media and used in pool card (university-supplied image; rights must be independently confirmed for ongoing commercial use).
- Consistent Tienne font, 11px card gaps, burgundy #A3263A / cream #FFF8F4. Inline sport SVG icons ensure the icon graphics display independently of CSS background URL loading.
- Native advertisement records, footer, 15 topics, Holiday Planner, all other topics untouched.

## QA
- `php -l` both plugin PHP files: pass.
- 1440 / 768 / 390px local DOM tests: no horizontal overflow; 39 inline SVG motifs; 4 facility cards; 8 sport branches; native top/bottom banners; bottom banner before 15-topic discovery; 4 valid anchor links; old generic topic notes absent.
- Live WordPress version and visitor HTML must be verified after upload.

## 1.0.3 — Photo credit display
- Removes inline photo credit labels from athletics hero, pool photo, Erdemir gym, and Guluc canoe event.
- Pexels attribution is optional and retained in source inventory/metadata.
- Wikimedia CC BY-SA 3.0 attribution (author, URL, license, cropped modification) remains reachable via an unobtrusive photo info control, rather than visible text labels. Other institutional source links likewise remain behind the photo info control.
- No other sections or pages changed.
