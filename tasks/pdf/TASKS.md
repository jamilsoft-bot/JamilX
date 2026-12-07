# JX PDF Extension Tasks

**Target:** `scripts/pdf/`  
**Reference plan:** `PDF_EXTENSION_IMPROVEMENT_PLAN.md`  
**Status:** Not started  
**Rule:** A task is complete only after its acceptance criteria have been executed and recorded. Code presence alone is not proof.

## P0 — Reliability and correctness

### PDF-001 — Validate numeric and drawing inputs
- [ ] Validate page dimensions, coordinates, line widths, font sizes, and colour channels.
- [ ] Reject NaN, infinity, malformed page sizes, and invalid dimensions.
- [ ] Validate rectangle styles and drawing parameters consistently.
- [ ] Define and test zero-width/zero-height shape behavior.
- [ ] Define and test zero-width line behavior.

**Acceptance:** Invalid and non-finite values are rejected predictably; valid drawing operations retain documented behavior.

### PDF-002 — Make text encoding behavior deterministic
- [ ] Validate UTF-8 input before conversion.
- [ ] Define behavior when `iconv` is unavailable.
- [ ] Handle conversion failures explicitly.
- [ ] Document current ASCII/Windows-1252 behavior.
- [ ] Do not claim full Unicode support until font embedding, character mapping, and shaping are implemented.

**Acceptance:** Unsupported or malformed text does not silently corrupt output; encoding limitations are explicit.

### PDF-003 — Correct graphics-state handling
- [ ] Separate text, fill, and stroke colours.
- [ ] Emit correct PDF operators for each colour state.
- [ ] Prevent drawing state from leaking unintentionally between operations.
- [ ] Add graphics-state save/restore support where required.

**Acceptance:** Text, fill, and stroke colours operate independently and predictably.

### PDF-004 — Secure HTTP output
- [ ] Sanitize output filenames before response headers are created.
- [ ] Reject CR/LF and header-injection attempts.
- [ ] Document D, I, F, and S output destinations.
- [ ] Avoid partial output when headers cannot be sent.

**Acceptance:** Filenames cannot inject headers; output behavior and failure conditions are documented.

### PDF-005 — Verify PDF serialization integrity
- [ ] Verify every indirect object reference resolves to an existing object.
- [ ] Verify stream lengths and cross-reference offsets use byte counts.
- [ ] Test empty command streams.
- [ ] Test multiple pages.
- [ ] Validate header, xref table, trailer, startxref offset, and EOF marker.

**Acceptance:** Generated PDFs have internally consistent object references, stream lengths, and byte offsets.

## P1 — Text layout and pagination

### PDF-006 — Add text measurement and wrapping
- [ ] Implement text-width measurement for supported built-in fonts.
- [ ] Add wrapping within a specified width.
- [ ] Add left, center, and right alignment.
- [ ] Add paragraph helpers with line and paragraph spacing.
- [ ] Handle empty lines and explicit line breaks.

**Acceptance:** Long paragraphs wrap within configured width and preserve explicit line breaks.

### PDF-007 — Add document flow and page breaks
- [ ] Add page margins and a document cursor.
- [ ] Add automatic page breaks at the bottom margin.
- [ ] Add explicit page-break methods.
- [ ] Define overflow and clipping policies.
- [ ] Keep layout units and coordinate conventions consistent and documented.

**Acceptance:** Content flows across pages without unintended clipping or overlap.

## P1 — Document components

### PDF-008 — Implement tables
- [ ] Add rows, columns, cell padding, borders, fills, and alignment.
- [ ] Support header rows and repeated headers after page breaks.
- [ ] Wrap cell text and calculate row heights.
- [ ] Define behavior for rows taller than a page.

**Acceptance:** Tables render consistently and paginate with repeated headers.

### PDF-009 — Implement image placement
- [ ] Select and document supported raster formats.
- [ ] Add image sizing and positioning.
- [ ] Preserve aspect ratio when requested.
- [ ] Validate image data and reject malformed or unsupported files.
- [ ] Document transparency and colour-space limitations.

**Acceptance:** Supported images render at the requested position and dimensions without distortion when aspect preservation is enabled.

### PDF-010 — Add headers, footers, and reusable layout helpers
- [ ] Add document-level and page-level header/footer configuration.
- [ ] Support page number and total-page placeholders.
- [ ] Allow first-page variations.
- [ ] Add reusable rules, boxes, labels, and section helpers.
- [ ] Keep margins and spacing consistent.

**Acceptance:** Headers and footers render on the intended pages and page numbering is correct.

## P2 — Typography and international text

### PDF-011 — Add embedded font support
- [ ] Design font registration and per-document font resource management.
- [ ] Support embedding TrueType/OpenType fonts where technically and legally appropriate.
- [ ] Implement correct character maps and glyph encoding.
- [ ] Define missing-glyph fallback behavior.
- [ ] Keep built-in Type 1 fonts as the lightweight default.

**Acceptance:** Embedded fonts render correctly in tested PDF readers; supported character coverage is documented from tests.

### PDF-012 — Evaluate right-to-left and complex-script support
- [ ] Assess required bidirectional text handling.
- [ ] Assess shaping requirements for complex scripts.
- [ ] Implement only with a defined shaping and glyph-positioning design.
- [ ] Test supported scripts and document unsupported cases.

**Acceptance:** Supported scripts render correctly in independent readers; unsupported scripts fail clearly rather than being misrepresented as supported.

## P2 — Advanced PDF operations (deferred)

### PDF-013 — Evaluate advanced document operations
- [ ] Evaluate metadata: title, author, subject, and keywords.
- [ ] Evaluate outlines and bookmarks.
- [ ] Evaluate links and basic annotations.
- [ ] Evaluate merging/importing existing PDF pages.
- [ ] Consider encryption and permission controls only after a security design review.
- [ ] Consider form fields only after core stability.

**Acceptance:** Each feature has a design and validation strategy before implementation; security features are not advertised before review.

## Continuous verification and release readiness

### PDF-014 — Establish verification baseline
- [ ] Confirm declared minimum PHP version.
- [ ] Run PHP lint on every PDF extension PHP file.
- [ ] Generate a one-page PDF containing text, lines, and shapes.
- [ ] Generate a multi-page PDF with mixed page sizes/orientations.
- [ ] Verify D, I, F, and S output modes in appropriate environments.
- [ ] Validate generated files with an independent PDF parser and a PDF reader.
- [ ] Test ASCII, Windows-1252, malformed UTF-8, and unsupported characters.
- [ ] Test invalid dimensions, non-finite values, and unsafe filenames.
- [ ] Record exact commands and results; distinguish static inspection from runtime tests.

**Acceptance:** A repeatable verification record exists and no runtime result is claimed unless it was actually executed.

## Release gate
- [ ] All P0 validation, encoding, graphics-state, output-safety, and serialization checks pass.
- [ ] Existing documented API remains compatible or breaking changes are documented.
- [ ] Independent PDF validation succeeds for generated test documents.
- [ ] Runtime checks are recorded separately from static review.
- [ ] README documents tested features, limitations, and examples.
- [ ] Known issues and unverified behavior are recorded.

## Scope constraints
- Keep the extension independent of JamilX framework classes.
- Preserve the public `JX_PDF` API where practical.
- Keep PDF serialization separate from layout logic.
- Do not make Composer or third-party runtime dependencies mandatory.
- Do not add GitHub Actions.
- Work on the requested branch; do not modify `main` without explicit instruction.
- Defer advanced features until core correctness and verification are complete.
