# JX PDF Extension — Improvement Plan

## Purpose

Evolve the existing dependency-free JX PDF extension into a dependable document-generation library while preserving its independent script-extension architecture and avoiding mandatory Composer or third-party runtime dependencies.

**Current implementation:** creates PDF 1.4 documents with text, standard Type 1 fonts, RGB text colour, lines, rectangles, multiple pages, standard/custom page sizes, and download/inline/file/string output.

**Verification status:** source inspection only. PHP execution, PDF generation, and external PDF validation have not been performed. No implementation item below should be considered complete until it is implemented and verified.

## Guiding principles

- Keep the extension independent of JamilX framework classes.
- Preserve the public `JX_PDF` API where practical; document any breaking changes.
- Keep the PDF writer focused on serialization and keep layout logic in the document API or dedicated helpers.
- Validate inputs before emitting PDF commands.
- Avoid silently corrupting or truncating text.
- Keep optional capabilities optional; do not make Composer a requirement.
- Treat generated PDF structure and byte offsets as correctness-critical.
- Clearly document supported encodings, fonts, units, and limitations.

## Phase 1 — Reliability and correctness

### Planned work

1. **Input validation**
   - Require finite numeric values for page dimensions, coordinates, line widths, font sizes, and colour channels.
   - Reject NaN, infinity, malformed custom page sizes, and invalid dimensions.
   - Validate rectangle styles and all drawing parameters consistently.
   - Define whether zero-width/zero-height shapes and zero-width lines are supported.

2. **Text encoding**
   - Validate UTF-8 input before conversion.
   - Define deterministic behavior when `iconv` is unavailable or conversion fails.
   - Keep the current ASCII/Windows-1252 capability explicit.
   - Avoid claiming full Unicode support until embedded fonts, character mapping, and shaping are implemented.

3. **Graphics state**
   - Separate text colour, fill colour, and stroke colour.
   - Emit the correct PDF operators for each state.
   - Ensure drawing state does not unintentionally leak between unrelated operations.
   - Add explicit save/restore graphics-state support where needed.

4. **HTTP output safety**
   - Sanitize output filenames before using them in response headers.
   - Prevent CR/LF and header injection.
   - Keep the existing D, I, F, and S destinations documented.
   - Avoid emitting partial output when headers cannot be sent.

5. **PDF serialization safeguards**
   - Confirm every indirect object reference points to an existing object.
   - Confirm stream lengths and xref offsets are byte counts.
   - Handle empty command streams and multiple pages.
   - Ensure output has a valid header, xref table, trailer, startxref offset, and EOF marker.

### Acceptance criteria

- Invalid or non-finite numeric inputs are rejected with predictable exceptions.
- Text, fill, and stroke colours behave independently.
- Output filenames cannot inject HTTP headers.
- PDF object references, stream lengths, and byte offsets are internally consistent.
- Existing documented usage remains compatible unless a change is explicitly documented.

## Phase 2 — Text layout and pagination

### Planned work

1. Add text width measurement for the supported built-in fonts.
2. Add automatic text wrapping within a specified width.
3. Add horizontal alignment: left, center, and right.
4. Add paragraph helpers with line spacing and paragraph spacing.
5. Add page margins and a document cursor.
6. Add automatic page breaks when content reaches the bottom margin.
7. Add configurable page-break behavior and explicit page-break methods.
8. Add text clipping or overflow policies where appropriate.

### Acceptance criteria

- Long paragraphs wrap without drawing beyond the configured content width.
- Text layout handles empty lines and explicit line breaks.
- Automatic page breaks preserve paragraph flow.
- Layout coordinates and units are documented and consistent.

## Phase 3 — Document components

### Planned work

1. **Tables**
   - Rows, columns, cell padding, borders, background fills, and alignment.
   - Header rows and repeated headers across page breaks.
   - Cell text wrapping and row-height calculation.
   - Predictable handling of rows that span or exceed a page.

2. **Images**
   - Add supported raster image formats through a clearly defined adapter or native parser.
   - Support sizing, aspect-ratio preservation, and positioning.
   - Validate image data and reject unsupported or malformed files.
   - Document transparency and colour-space limitations.

3. **Headers and footers**
   - Per-document and per-page header/footer callbacks or equivalent configuration.
   - Page number and total-page placeholders.
   - Optional first-page variations.

4. **Reusable layout helpers**
   - Horizontal rules, boxes, labels, and simple document sections.
   - Consistent margins, spacing, and typography.

### Acceptance criteria

- Tables can flow across pages with repeated headers.
- Images preserve aspect ratio when requested.
- Headers and footers render consistently on all applicable pages.
- Page numbering supports both current page and total page count.

## Phase 4 — Typography and international text

### Planned work

1. Support embedding TrueType/OpenType fonts where technically and legally appropriate.
2. Add font resource management and per-document font registration.
3. Implement character maps and correct glyph encoding.
4. Define support for right-to-left scripts and complex text shaping.
5. Document fallback behavior for missing glyphs.
6. Keep the built-in Type 1 fonts available as a lightweight default.

### Acceptance criteria

- Embedded fonts render reliably in common PDF readers.
- Character mapping is correct for supported scripts.
- Unsupported scripts or glyphs fail clearly rather than producing misleading output.
- Unicode support is described by tested script coverage, not by a blanket claim.

## Phase 5 — Advanced PDF operations

These are separate capabilities and should not be mixed into the initial document-generation core.

### Planned work

- Merge existing PDF documents.
- Import or reuse pages from existing PDFs.
- Add metadata such as title, author, subject, and keywords.
- Add document outlines/bookmarks.
- Add links and basic annotations.
- Add encryption and permission controls only after a security-focused design review.
- Consider form fields and other interactive PDF features as a later extension.

### Acceptance criteria

- Imported documents preserve page content and dimensions.
- Metadata and navigation structures are readable in standard PDF viewers.
- Security features are not advertised until their implementation has been independently reviewed.

## Phase 6 — Verification and release readiness

Runtime testing may be unavailable in some development environments. In that case, static inspection must be reported separately and must never be represented as successful runtime testing.

### Static review checklist

- Review PHP syntax and compatibility with the declared minimum PHP version.
- Review public method contracts and exception behavior.
- Check PDF object numbering and references.
- Check stream lengths and xref byte offsets.
- Check escaping of PDF string literals and output headers.
- Review numeric validation and malformed input handling.
- Review encoding conversions and binary-safe operations.
- Check extension loader compatibility and standalone inclusion.

### Runtime checks when an execution environment becomes available

1. Run PHP lint on every extension PHP file.
2. Generate a one-page PDF containing text, lines, and shapes.
3. Generate a multi-page PDF with mixed page sizes and orientations.
4. Verify D, I, F, and S output modes in appropriate environments.
5. Open generated files with at least one PDF reader and validate them with an independent PDF parser.
6. Test ASCII, Windows-1252, malformed UTF-8, and unsupported characters.
7. Test invalid numeric values, invalid dimensions, and unsafe filenames.
8. Test long paragraphs, table pagination, images, and embedded fonts as those features are implemented.

### Release requirements

- Update the extension README with the actual supported API and limitations.
- Include examples for major features.
- Record the exact checks performed and their results.
- List unverified behavior and known limitations.
- Do not mark a phase complete solely because its code has been committed.

## Suggested implementation order

| Order | Workstream | Priority |
|---|---|---|
| 1 | Phase 1 — Reliability and correctness | Critical |
| 2 | Phase 2 — Text layout and pagination | High |
| 3 | Phase 3 — Tables, images, headers, and footers | High |
| 4 | Phase 4 — Embedded fonts and international text | Medium |
| 5 | Phase 5 — Advanced PDF operations | Later |
| 6 | Phase 6 — Verification and release readiness | Continuous |

## Current baseline

The existing extension consists of:

- `scripts/pdf/pdf.php` — extension entry point.
- `scripts/pdf/src/JXPDF.php` — public document API and drawing commands.
- `scripts/pdf/src/PDFWriter.php` — PDF object and cross-reference serializer.
- `scripts/pdf/README.md` — extension usage and current limitations.

This plan describes future work. It does not claim that any planned improvement has already been implemented.
