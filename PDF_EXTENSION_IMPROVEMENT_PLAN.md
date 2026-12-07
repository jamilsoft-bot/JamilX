# JX PDF Extension — Improvement Plan

## Purpose

Evolve the existing dependency-free JX PDF extension into a dependable document-generation library while preserving its independent script-extension architecture and avoiding mandatory Composer or third-party runtime dependencies.

**Current implementation:** creates PDF 1.4 documents with text, standard Type 1 fonts, RGB text colour, lines, rectangles, multiple pages, standard/custom page sizes, and download, inline, file, or string output.

**Verification status:** source inspection only. PHP execution, PDF generation, and external PDF validation have not been performed. Planned improvements below are not implemented until their code and verification are complete.

## Guiding principles

- Keep the extension independent of JamilX framework classes.
- Preserve the public `JX_PDF` API where practical; document breaking changes.
- Keep PDF serialization separate from layout logic.
- Validate inputs before emitting PDF commands.
- Avoid silently corrupting or truncating text.
- Keep optional capabilities optional; Composer must not become mandatory.
- Treat PDF object references, stream lengths, and byte offsets as correctness-critical.
- Document supported encodings, fonts, units, and limitations accurately.

## Phase 1 — Reliability and correctness

### Planned work

1. **Input validation**
   - Require finite numeric values for page dimensions, coordinates, line widths, font sizes, and colour channels.
   - Reject NaN, infinity, malformed custom page sizes, and invalid dimensions.
   - Validate rectangle styles and drawing parameters consistently.
   - Define whether zero-width/zero-height shapes and zero-width lines are supported.

2. **Text encoding**
   - Validate UTF-8 input before conversion.
   - Define deterministic behavior when `iconv` is unavailable or conversion fails.
   - Keep current ASCII/Windows-1252 capability explicit.
   - Do not claim full Unicode support until embedded fonts, character mapping, and shaping are implemented.

3. **Graphics state**
   - Separate text colour, fill colour, and stroke colour.
   - Emit the correct PDF operators for each state.
   - Prevent drawing state from unintentionally leaking between operations.
   - Add graphics-state save/restore support where needed.

4. **HTTP output safety**
   - Sanitize output filenames before using them in response headers.
   - Prevent CR/LF and header injection.
   - Document the existing D, I, F, and S destinations.
   - Avoid emitting partial output when headers cannot be sent.

5. **PDF serialization safeguards**
   - Confirm every indirect object reference points to an existing object.
   - Confirm stream lengths and xref offsets are byte counts.
   - Handle empty command streams and multiple pages.
   - Ensure output has a valid header, xref table, trailer, startxref offset, and EOF marker.

### Acceptance criteria

- Invalid or non-finite numeric inputs are rejected predictably.
- Text, fill, and stroke colours behave independently.
- Output filenames cannot inject HTTP headers.
- PDF object references, stream lengths, and byte offsets are internally consistent.
- Existing documented usage remains compatible unless a change is explicitly documented.

## Phase 2 — Text layout and pagination

### Planned work

1. Add text-width measurement for supported built-in fonts.
2. Add automatic text wrapping within a specified width.
3. Add horizontal alignment: left, center, and right.
4. Add paragraph helpers with line spacing and paragraph spacing.
5. Add page margins and a document cursor.
6. Add automatic page breaks when content reaches the bottom margin.
7. Add configurable page-break behavior and explicit page-break methods.
8. Add text clipping or overflow policies where appropriate.

### Acceptance criteria

- Long paragraphs wrap without exceeding configured content width.
- Text layout handles empty lines and explicit line breaks.
- Automatic page breaks preserve paragraph flow.
- Layout coordinates and units are documented and consistent.

## Phase 3 — Document components

### Tables

- Support rows, columns, cell padding, borders, background fills, and alignment.
- Support header rows and repeated headers across page breaks.
- Wrap cell text and calculate row heights.
- Define predictable behavior for rows that span or exceed a page.

### Images

- Support selected raster formats through a clearly defined adapter or native parser.
- Support sizing, aspect-ratio preservation, and positioning.
- Validate image data and reject unsupported or malformed files.
- Document transparency and colour-space limitations.

### Headers and footers

- Provide per-document and per-page header/footer callbacks or equivalent configuration.
- Support page number and total-page placeholders.
- Allow optional first-page variations.

### Reusable layout helpers

- Add horizontal rules, boxes, labels, and simple document sections.
- Provide consistent margins, spacing, and typography.

### Acceptance criteria

- Tables flow across pages with repeated headers.
- Images preserve aspect ratio when requested.
- Headers and footers render consistently on applicable pages.
- Page numbering supports current page and total page count.

## Phase 4 — Typography and international text

### Planned work

1. Support embedding TrueType/OpenType fonts where technically and legally appropriate.
2. Add font resource management and per-document font registration.
3. Implement character maps and correct glyph encoding.
4. Define support for right-to-left scripts and complex text shaping.
5. Document fallback behavior for missing glyphs.
6. Keep built-in Type 1 fonts available as a lightweight default.

### Acceptance criteria

- Embedded fonts render reliably in common PDF readers.
- Character mapping is correct for supported scripts.
- Unsupported scripts or glyphs fail clearly rather than producing misleading output.
- Unicode support is described by tested script coverage, not by a blanket claim.

## Phase 5 — Advanced PDF operations

These capabilities should remain separate from the initial document-generation core.

### Planned work

- Merge existing PDF documents.
- Import or reuse pages from existing PDFs.
- Add metadata: title, author, subject, and keywords.
- Add document outlines and bookmarks.
- Add links and basic annotations.
- Consider encryption and permission controls only after a security-focused design review.
- Consider form fields and other interactive PDF features as later work.

### Acceptance criteria

- Imported documents preserve page content and dimensions.
- Metadata and navigation structures are readable in standard PDF viewers.
- Security features are not advertised until independently reviewed.

## Phase 6 — Verification and release readiness

Runtime testing may be unavailable in some development environments. Static inspection must be reported separately and must never be represented as successful runtime testing.

### Static review checklist

- Review PHP syntax and compatibility with the declared minimum PHP version.
- Review public method contracts and exception behavior.
- Check PDF object numbering and references.
- Check stream lengths and xref byte offsets.
- Check escaping of PDF string literals and output headers.
- Review numeric validation and malformed-input handling.
- Review encoding conversions and binary-safe operations.
- Check extension-loader compatibility and standalone inclusion.

### Runtime checks when an execution environment is available

1. Run PHP lint on every extension PHP file.
2. Generate a one-page PDF containing text, lines, and shapes.
3. Generate a multi-page PDF with mixed page sizes and orientations.
4. Verify D, I, F, and S output modes in appropriate environments.
5. Open generated files with at least one PDF reader and validate them with an independent PDF parser.
6. Test ASCII, Windows-1252, malformed UTF-8, and unsupported characters.
7. Test invalid numeric values, invalid dimensions, and unsafe filenames.
8. Test paragraph wrapping, table pagination, images, and embedded fonts as those features are implemented.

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

This document describes future work. It does not claim that any planned improvement has already been implemented.
