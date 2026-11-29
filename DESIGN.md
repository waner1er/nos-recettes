---
name: La Boîte à Recettes
description: A family recipe box for young cooks, printed like a home-made risograph notebook.
colors:
  bleu-riso: "#0078BF"
  rose-fluo: "#FF48B0"
  jaune-imprimerie: "#FFE800"
  lignes-bristol: "#B9D7EE"
  papier: "#F5F3EE"
  blanc: "#FFFFFF"
  encre: "#141414"
  encre-douce: "#4D4A44"
  indice: "#6A665E"
typography:
  display:
    fontFamily: "Anybody, sans-serif"
    fontSize: "clamp(60px, 9.5vw, 136px)"
    fontWeight: 900
    lineHeight: 0.86
    letterSpacing: "-0.02em"
    fontVariation: "\"wdth\" 125"
  headline:
    fontFamily: "Anybody, sans-serif"
    fontSize: "32px"
    fontWeight: 800
    lineHeight: 1.05
    fontVariation: "\"wdth\" 115"
  number:
    fontFamily: "Anybody, sans-serif"
    fontSize: "46px"
    fontWeight: 900
    lineHeight: 1
    fontVariation: "\"wdth\" 120"
  body:
    fontFamily: "Atkinson Hyperlegible Next, system-ui, sans-serif"
    fontSize: "19px"
    fontWeight: 400
    lineHeight: 1.5
  body-step:
    fontFamily: "Atkinson Hyperlegible Next, system-ui, sans-serif"
    fontSize: "21px"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Atkinson Hyperlegible Mono, ui-monospace, monospace"
    fontSize: "15px"
    fontWeight: 700
    letterSpacing: "0.08em"
  handwritten:
    fontFamily: "Playwrite FR Moderne, cursive"
    fontSize: "19px"
    fontWeight: 400
    lineHeight: 1.9
rounded:
  none: "0px"
spacing:
  xs: "6px"
  sm: "10px"
  md: "16px"
  lg: "28px"
  xl: "44px"
  gutter-mobile: "16px"
  gutter: "28px"
  page-max: "1200px"
  form-max: "880px"
components:
  button-primary:
    backgroundColor: "{colors.encre}"
    textColor: "{colors.blanc}"
    rounded: "{rounded.none}"
    padding: "0 24px"
    height: "58px"
  button-primary-hover:
    backgroundColor: "{colors.jaune-imprimerie}"
    textColor: "{colors.encre}"
  button-secondary:
    backgroundColor: "{colors.blanc}"
    textColor: "{colors.encre}"
    rounded: "{rounded.none}"
    padding: "0 18px"
    height: "50px"
  button-secondary-hover:
    backgroundColor: "{colors.jaune-imprimerie}"
  button-toggle-on:
    backgroundColor: "{colors.encre}"
    textColor: "{colors.jaune-imprimerie}"
    rounded: "{rounded.none}"
    padding: "0 22px"
    height: "56px"
  tab:
    backgroundColor: "{colors.blanc}"
    textColor: "{colors.encre}"
    rounded: "{rounded.none}"
    padding: "0 20px"
    height: "50px"
  tab-active:
    backgroundColor: "{colors.encre}"
    textColor: "{colors.jaune-imprimerie}"
    height: "58px"
  sticker:
    backgroundColor: "{colors.rose-fluo}"
    textColor: "{colors.encre}"
    typography: "{typography.label}"
    rounded: "{rounded.none}"
    padding: "3px 10px"
  input:
    backgroundColor: "{colors.blanc}"
    textColor: "{colors.encre}"
    rounded: "{rounded.none}"
    padding: "0 16px"
    height: "58px"
  tip-card:
    backgroundColor: "{colors.jaune-imprimerie}"
    textColor: "{colors.encre}"
    rounded: "{rounded.none}"
    padding: "30px 24px 22px"
  thumbnail:
    backgroundColor: "{colors.blanc}"
    rounded: "{rounded.none}"
    size: "112px"
---

# Design System: La Boîte à Recettes

## Overview

**Creative North Star: "Le Carnet de cuisine tamponné"**

The site is a kitchen notebook that the family fills in and stamps as they go. Every recipe is a numbered card filed in a box; every action leaves a mark: a tick in an ink square, a yellow highlighter stroke over a finished step, a "Rangée !" stamp slapped on at an angle once a recipe is filed. The printing method is home risograph: flat inks that overprint each other (`mix-blend-mode: multiply`), halftone dot screens, black 2 px rules, and labels stuck on slightly crooked.

Density is generous because the reader is 9 to 12 and the device sits on a kitchen counter: text from 19 px, targets from 48 px, one idea per row. Expression lives in the display type, the ink overprints and the crooked stickers; the reading and doing parts (ingredients, steps, forms) stay plain, square and calm so a child never loses their place.

Confirmed rejections, from the approved hand-off: no rounded corners, no soft shadows, no decorative gradients.

**Key Characteristics:**
- Square corners everywhere, framed by 2 px ink rules.
- Three flat risograph inks on warm paper, overprinting in multiply.
- Ultra-wide heavy display type against hyperlegible body text.
- Handwritten notes for the family's voice ("trouvée par…").
- Crooked stickers and stamps (rotated −2° to −6°) as the only tilted elements.
- State is shown by ink, not by depth: filled square, highlighter, strike-through.

## Colors

Three risograph inks on off-white paper, printed with a near-black ink; colour marks things, it never fills whole surfaces except in the header decoration.

### Primary
- **Bleu Riso** (`bleu-riso`): the big numbers only: recipe numbers in the summary, the card number and step numbers. It is too light for small text on paper, so it never appears below 24 px bold. Approved alternates for the same role: sapin `#00838A`, violet `#765BA7`.

### Secondary
- **Rose Fluo** (`rose-fluo`): stickers ("Coup de cœur", "Avec un adulte"), the "Rangée !" stamp, filled rating stars, the error marker square, the bristol card's margin line and halftone dot screens. Text on it is always ink.

### Tertiary
- **Jaune Imprimerie** (`jaune-imprimerie`): hover fill on every interactive element, the highlighter under finished steps, the "tip for little chefs" card, the focus halo, and text colour on ink-filled (selected) controls.

### Neutral
- **Papier** (`papier`): page background.
- **Blanc** (`blanc`): fields, thumbnails, inactive tabs and secondary buttons, the "En bref" strip, the bristol form card.
- **Encre** (`encre`): all text, every rule and border, primary buttons and selected controls.
- **Encre douce** (`encre-douce`): secondary text only: tab counters, struck-through ingredients.
- **Indice** (`indice`): placeholder text in fields.
- **Lignes bristol** (`lignes-bristol`): the ruled lines of the recipe form card, every 40 px.

### Named Rules
**The Big Blue Rule.** Bleu Riso is reserved for numbers at 24 px bold or larger. Anything smaller is ink.

**The Ink-On-Colour Rule.** Text sitting on rose or yellow is always Encre; text on Encre is white or Jaune Imprimerie. Never white on rose or yellow.

**The Overprint Rule.** Decorative ink shapes (disc, square, dot screen) overlap in `multiply`, like a second pass through the printer; they are `aria-hidden` and hidden below 768 px.

## Typography

**Display Font:** Anybody (variable, width 50–150 %, weight 400–900), fallback sans-serif
**Body Font:** Atkinson Hyperlegible Next (400 / 700 / 800), fallback system-ui
**Label/Mono Font:** Atkinson Hyperlegible Mono (700)
**Handwritten Font:** Playwrite FR Moderne (400)

**Character:** a stretched, poster-weight display face shouting the titles, paired with a typeface designed for reading ease; the mono reads like a label maker and the cursive like a parent's pen in the margin. All four are self-hosted (no request to Google Fonts).

### Hierarchy
- **Display** (900, `clamp(60px, 9.5vw, 136px)`, line-height 0.86, width 125 %, −0.02em): the site title and each recipe title (`clamp(60px, 9vw, 128px)`, line-height 0.88); "Nouvelle recette" at `clamp(48px, 7vw, 88px)`.
- **Number** (900, 46 px summary / 40 px card / 54 px steps, width 120 %): card and step numbers in Bleu Riso.
- **Headline** (800, 30–32 px, line-height 1.05, width 112–115 %): section titles ("Sommaire", "Ingrédients", "Étapes") and recipe names in the summary list; 28 px width 110 % for the "En bref" values.
- **Body** (400, 19 px, line-height 1.5): default text; ingredient names at 20 px; step text at 21 px. Form labels and buttons use 800 at 19–20 px.
- **Label** (Mono 700, 14–15 px, 0.08em, uppercase): small captions, categories, counters ("2 / 6 prêts"), quantities (18 px, not uppercase).
- **Handwritten** (Playwrite 400, 17–24 px, line-height 1.7–1.9): the family's voice only: tagline, "trouvée par…", "coche ce que tu as déjà sorti", the rating word.

### Named Rules
**The Three Voices Rule.** Anybody announces, Atkinson instructs, Playwrite speaks for the family. Never set instructions in Playwrite or Anybody.

**The Wide Line-Height Rule.** Playwrite always gets line-height 1.7 or more; its loops collide otherwise.

## Layout

A single centred column, max 1200 px (form: 880 px), with 28 px side gutters that drop to 16 px under 640 px. Full-bleed 2 px ink rules separate bands (top strip, header, "En bref", content, footer); content inside each band aligns to the column.

The summary is a list, not a grid: one recipe per full-width row (number, 112 px thumbnail, title block, meta block, arrow), wrapping on narrow screens. The recipe card puts ingredients (min 340 px) and steps (min 480 px, takes the rest) side by side, stacking below about 900 px. Sections are spaced 36–44 px apart; rows inside a list are separated by rules, not gaps (solid between recipes, dashed between ingredients and steps).

Decoration (header disc, square, big icon) is absolutely positioned on the right of the header and hidden below 768 px.

## Elevation & Depth

Completely flat. There are no shadows anywhere; depth is printed, not lit. Layering comes from overprinted inks in `multiply`, from a tab sitting on the rule beneath it (the active tab overlaps the rule by 2 px), and from paper objects placed on top: a sticker rotated a few degrees, a strip of translucent tape on the tip card.

The only `box-shadow` in the system is the keyboard focus halo (3 px ink outline offset 3 px, plus a 7 px Jaune Imprimerie ring), which is a highlighter mark, not elevation.

### Named Rules
**The Printed-Not-Lit Rule.** If something needs to stand out, give it ink, a rule, a tilt or a sticker; never a shadow.

## Shapes

Every corner is square (0 px), including inputs, buttons and the photo frame. The only round shapes are decorative (ink discs and the halftone dots). Borders are 2 px Encre solid for structure, 2 px dashed for list dividers, the empty state and "undo" buttons, and 4 px for the "Rangée !" stamp. Tilts are reserved for stuck-on objects: stickers −2° to −5°, the tip card −1.5°, the photo drop zone −1.5°, the done-step check −6°, the header square ±8–11°.

## Components

### Buttons
Tactile, square and loud enough for a child's thumb.
- **Shape:** square (0 px), 2 px ink border, min height 50–62 px.
- **Primary:** Encre fill, white 800 text, 24–30 px horizontal padding ("Ajouter une recette", "Ranger dans la boîte").
- **Secondary:** white fill, ink text ("Retour au sommaire", "C'est fait !", servings −).
- **Hover:** both turn Jaune Imprimerie with ink text, 120 ms colour transition.
- **Undo variant:** dashed border on transparent ("Oups, pas encore").
- **Toggle selected:** Encre fill with Jaune Imprimerie text and `aria-pressed="true"` (category and difficulty choices).
- **Disabled:** 50–60 % opacity, not-allowed cursor.

### Category Tabs
- **Style:** white tabs with a 2 px ink border and no bottom border, sitting on a 2 px rule; label 800 plus a mono counter in Encre douce.
- **Active:** Encre fill, Jaune Imprimerie text and counter, 8 px taller, overlapping the rule.

### Stickers
- **Style:** Rose Fluo (or Jaune Imprimerie) with a 2 px ink border, Mono 13 px uppercase, rotated −2° to −5°. "Avec un adulte : ça chauffe !" uses 800 body text and a flame icon.

### Cards / Containers
- **Recipe row:** full-width link, 20 px vertical padding, separated by ink rules; the whole row turns Jaune Imprimerie on hover and its arrow slides 6 px right.
- **Tip card ("L'astuce des petits chefs"):** Jaune Imprimerie with a 2 px ink border, tilted −1.5°, a translucent white tape strip across the top edge.
- **Bristol form card:** white with a 2 px rose margin line at 64 px and Lignes bristol rules every 40 px; padding 28–36 px, 96 px on the margin side.
- **Empty state:** white with a 2 px dashed ink border.

### Inputs / Fields
- **Style:** white fill, 2 px ink border, square, height 58–68 px, 20–26 px text. Textareas are transparent so the bristol lines show through, with a 40 px line-height matching the ruling.
- **Focus:** 3 px ink outline offset 3 px plus a 7 px Jaune Imprimerie halo.
- **Error:** message under the field in Mono 15 px bold, led by a 14 px Rose Fluo square with an ink border; `aria-invalid` and `aria-describedby` set.

### Navigation
- **Top strip:** site name in Anybody 22 px and a secondary "Retour au sommaire" button, on a 2 px bottom rule.
- **Summary header:** Mono uppercase strip ("Édition maison · Tome 1"), then the display title and handwritten tagline over the ink decoration.

### Collage Thumbnail (signature)
A 112 px white square with a 2 px ink border, containing a 78 px halftone disc, a 58 px ink square rotated in multiply and a line-drawn recipe icon (stack, cake, bowl, cookie, cup) in ink on top. Eight fixed compositions from the mockup, assigned by recipe id; a real photo replaces the collage when one exists.

### Difficulty Meter
Three squares (11–16 px, 2 px border): filled up to the level, always followed by the word (Facile / Moyen / Défi).

### Step Item
Number in Bleu Riso; once done, the number becomes an ink square with a yellow tick rotated −6°, the text gets a Jaune Imprimerie highlighter band across its lower half, and "C'est fait !" swaps to the dashed "Oups, pas encore". When every step is done, an ink banner with yellow display text ("C'est prêt, bon appétit !") appears at −2°.

## Do's and Don'ts

### Do:
- **Do** frame structure with 2 px Encre rules and keep every corner square (0 px).
- **Do** use Jaune Imprimerie as the universal hover and highlight colour, and the 3 px ink outline plus 7 px yellow halo for keyboard focus.
- **Do** keep Bleu Riso for numbers at 24 px bold or larger.
- **Do** pair every difficulty meter, icon button and sticker with words (or an `aria-label`).
- **Do** keep touch targets at 48 px or more and body text at 19 px or more.
- **Do** mark decoration `aria-hidden` and hide it below 768 px.

### Don't:
- **Don't** round corners.
- **Don't** add soft shadows; the focus halo is the only shadow.
- **Don't** use decorative gradients; the only gradients allowed are functional: the halftone dot screen, the highlighter band and the bristol ruling.
- **Don't** put small text in Bleu Riso, or white text on Rose Fluo or Jaune Imprimerie.
- **Don't** tilt anything that is read or clicked as content (fields, step text, ingredient rows); tilts belong to stuck-on objects.
