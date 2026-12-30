# Clarity Mirror (A.R. ASCENDANCY)

Clickable demo of Clarity Mirror, the private reflection space for Alina Rogall's 1:1 clients.
Taken out of the website prototype (`ar-ascendancy-homepage-concept`) on 30 Dec 2026: only
Clarity Mirror and what it uses are kept; the website pages are removed. Nothing else changed.

The demo runs in the browser only: invented sample clients, no login backend, no database,
no emails. Everything resets on reload.

## Run

```bash
npm install
cp .env.example .env.local   # then set ACCESS_KEY
npm run dev                  # http://localhost:3000
```

Open `http://localhost:3000/?key=<ACCESS_KEY>` once; the cookie then lets you in.
Without the key every page shows `/zugang` (private preview).

Build for production: `npm run build`, then `npm start`.

## Addresses

| Path | What |
| --- | --- |
| `/` | Redirects to `/clarity-mirror` |
| `/clarity-mirror` | Version 1 "calm" (sidebar, welcome card, list and reading pane) |
| `/clarity-mirror/v2` | Version 2 "clear" (tabs, cards, weekly rhythm, timeline) |
| `/zugang` | Page shown without the access key |

Add `?lang=en` for English; the demo also has its own DE | EN switch.
Demo password `clarity-demo`, Alina's two-step code `482913` (both pre-filled).

## Files

| File | What |
| --- | --- |
| `components/clarity/ClarityMirror.tsx` | The whole app (client component): screens, state, icons |
| `lib/clarity-ui.ts` | All interface texts, German and English |
| `lib/clarity-demo.ts` | Sample clients and reflections, programmes, Alina's welcome text and guidelines |
| `app/clarity-mirror/clarity.css` | Clarity Mirror styles (`.cmx-*`) |
| `app/globals.css` | Brand colours and fonts (Tailwind 4 `@theme`) |
| `app/fonts.ts` | Local fonts: Manrope, Bodoni Moda, Caviar Dreams, Pinyon Script |
| `middleware.ts` | Access gate (`ACCESS_KEY`, cookie `ara_concept_access`) |
| `public/media`, `public/logo` | Alina's photos and logo, unchanged |

## Changes compared with the website project

- Removed all website pages, components and the `/api/img` route; removed the unused
  packages `sharp` and `potrace` and the fonts the demo does not use (Great Vibes, Allura).
- Added `app/page.tsx` (redirect to `/clarity-mirror`) and this README.
- The consent screen's privacy link now points to the live site
  (`https://ar-ascendancy.com/datenschutz/` and `/en/privacy-policy/`), because the privacy pages
  are no longer in this project.
- Page title of the root layout changed to "Clarity Mirror | A.R. ASCENDANCY".
- `noindex` and `no-referrer` headers kept.

Screens were compared with the original project at 1440 px and 390 px: identical.
