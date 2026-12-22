# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
Primary: non-lawyer staff at Turkish SMEs who own KVKK compliance (uyum sorumlusu). They paste or upload their own aydınlatma metni, see which required headings are missing or weak, fix the text, and re-analyze as a new version. Secondary roles inside the product: experts (uzman) who review requested analyses, and admins who manage roles and the audit log.

## Product Purpose
VeriLex checks Turkish KVKK aydınlatma metinleri against 8 checks (6 core, 2 complementary) and shows, for every check, the matching sentences from the text as evidence plus a concrete improvement suggestion. Success: the user understands what is missing in one glance, fixes it, and can hand a clean report to a manager or client.

## Positioning
Evidence over a black-box score: each finding is traced to the exact sentence in the source text, and a human expert can confirm or override it. The score is pattern coverage, never a legal compliance grade.

## Operating Context
Report is used three ways (all confirmed): fixing the text and re-analyzing as a new version; downloading/printing a PDF to present to a manager or client; requesting expert review. Inputs: pasted text, PDF, DOCX, TXT, images (client-side OCR). Guests get one analysis before sign-in.

## Capabilities and Constraints
- PHP server-rendered views, one stylesheet (`assets/app.css`), vanilla JS (`assets/app.js`, ES modules for import/PDF).
- Strict CSP: no inline styles or scripts; SVG charts sized by classes/attributes.
- Element IDs and data-* hooks used by JS and tests must be preserved.
- Left sidebar navigation must stay on the left (user requirement).
- Statuses: Bulgu var / Kısmi / Bulgu yok; expert verdicts Yeterli / Yetersiz / Belirsiz.
- Automated results are not legal advice or a compliance certificate; this disclaimer must stay visible on reports.

## Brand Commitments
Name VeriLex. User confirmed only the left sidebar layout must be preserved; the logo, colors and theme are open to change.

## Evidence on Hand
Three built-in sample texts (`app/samples.php`). No customer logos, testimonials, or usage numbers exist: do not invent any.

## Product Principles
1. Every claim on a report points at evidence in the user's own text.
2. Missing items come first; what to do next is always one step away.
3. The report must read as a professional document a manager could receive as-is.
4. Never overstate: coverage score, not compliance.

## Accessibility & Inclusion
Turkish UI; axe audit hook exists (`assets/a11y-audit.js`). Status is never color-only; keyboard and reduced-motion support required.
