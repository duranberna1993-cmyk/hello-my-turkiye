# Third-Party Licences and Attribution

Prepared for the 13 December 2026 staging baseline transfer. The source
backup contained no LICENSE, COPYING or NOTICE files. The entries below are
based on evidence embedded in the files themselves.

## Verified

- **Tienne** (`Tienne-Regular.ttf`, `Tienne-Bold.ttf`, `Tienne-Black.ttf`):
  SIL Open Font License 1.1. Copyright (c) 2011 Vernon Adams.
  Evidence: embedded TTF metadata ("SIL Open Font License, Version 1.1").
- **HMTSerif** (`HMTSerif-Regular.ttf`, `HMTSerif-Bold.ttf`): derivative of
  Tienne. The embedded metadata retains the same OFL 1.1 notice and the
  Vernon Adams copyright. The font names were changed to HMTSerif, while the
  metadata still references the reserved name "Tienne". The OFL text must
  accompany redistribution.
- **Astra theme** (`functions.php`, `style.css` only): GNU General Public
  License v2 or later, Brainstorm Force. Evidence: the `style.css` header.

## Not verified

- **HMT plugins:** no licence statement was found. Treated as
  proprietary/internal until the owner records a licence.
- **hello-my-turkiye plugin:** no licence statement was found in the backed-up
  files.
- **Media assets** (296 WebP, 93 JPG, 1 PNG, plus SVG motifs): no per-file
  licence or attribution record. Some JSON records contain source/credit
  fields, but they were not individually verified.
- **Astra theme remainder:** only the two files above are included in this
  baseline.

## Excluded

- Nine test ZIP packages (about 30 MB) were excluded from this baseline.
