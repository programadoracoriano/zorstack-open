# Color Instructions
# Main Color Palette
- Use tailwind's color palette as the base for the project's color scheme.
## Primary Colors
- Primary: rose-900
- Primary Variant 2: rose-700

## Secondary Colors
- Secondary: stone-500
- Secondary Light: stone-700
- Secondary Dark: stone-900

## Text Colors
- p: stone-900
- h1: stone-900
- h2: stone-900
- h3: stone-900
- h4: stone-900
- h5: stone-900
- h6: stone-900
- a: stone-900
- blockquote: stone-900
- small: stone-900
- strong: stone-900
- em: stone-900
- mark: stone-900

## Cream Colors
- Cream: #f2ece1;
- Cream Light: #faf7f2;
- Cream Dark: #e0d8cc;
- Cream Card: #fffdf9;

## Color Palette & Visual Hierarchy (Tailwind CSS)
- Use Tailwind's built-in `rose` and `stone` palettes combined with the project's custom `cream` tokens.

### Brand & Surface Tokens
- **Primary:** `rose-900` (main accents, primary buttons, highlighted headings)
- **Primary Variant:** `rose-700` (hover states, secondary accents)
- **Secondary:** `stone-500` (muted/meta text), `stone-700` (subheadings/icons), `stone-900` (default text)
- **Cream Surfaces:**
  - `cream` (`#f2ece1`): Article and main content backgrounds
  - `cream-light` (`#faf7f2`): Subtle page/section backgrounds
  - `cream-dark` (`#e0d8cc`): Borders and dividers
  - `cream-card` (`#fffdf9`): Card surfaces

### Usage & Contrast Rules
- **Body & General Text:** Default to `text-stone-900` across paragraphs, links, blockquotes, lists, and inline text (`strong`, `em`, `small`, `mark`) on light/cream backgrounds.
- **Headings:** Use `text-rose-900` for primary headings to establish visual hierarchy, or `text-stone-900` for secondary/card headings.
- **Dark/Rose Surfaces:** Always pair `bg-rose-900` or `bg-rose-700` backgrounds with light cream text (`#f2ece1` / `#faf7f2`) for high contrast.
- **Cards, Borders & Shadows:** Style cards with the `cream-card` (`#fffdf9`) background, `cream-dark` (`#e0d8cc`) borders, and subtle cream-toned shadows.
- **Tailwind Implementation:** Prefer defined theme classes (e.g., `bg-cream`, `bg-cream-card`, `border-cream-dark`) if configured in the project's CSS `@theme`; otherwise, use Tailwind arbitrary values (`bg-[#f2ece1]`, `bg-[#fffdf9]`, `border-[#e0d8cc]`) rather than guessing standard Tailwind colors like `amber` or `orange`.
