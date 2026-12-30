# Clarity Mirror (A.R. ASCENDANCY)

Clickable demo of Clarity Mirror, the private reflection space for Alina Rogall's 1:1 clients.
Taken out of the website prototype (`ar-ascendancy-homepage-concept`) on 30 Dec 2026: only
Clarity Mirror and what it uses are kept; the website pages are removed. Nothing else changed.

The demo runs in the browser only: invented sample clients, no login backend, no database,
no emails. Everything resets on reload.

The real system is the WordPress plugin in `wordpress/` (see `wordpress/README.md`).

## Run

```bash
npm install
npm run dev                  # http://localhost:3000
```

No access key or environment variables are needed: anyone with the address can open the demo.
Search engines are told not to index it.

Build for production: `npm run build`, then `npm start`.

## Addresses

| Path | What |
| --- | --- |
| `/` | Redirects to `/clarity-mirror` |
| `/clarity-mirror` | The demo in the approved design, formerly "Version 1" (sidebar, welcome card, list and reading pane) |
| `/clarity-mirror/v2` | Redirects to `/clarity-mirror` (Version 2 was removed) |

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
| `public/media`, `public/logo` | Alina's photos and logo, unchanged |

## Changes compared with the website project

- Removed all website pages, components and the `/api/img` route; removed the unused
  packages `sharp` and `potrace` and the fonts the demo does not use (Great Vibes, Allura).
- Removed the access gate (`middleware.ts`, `/zugang`, `ACCESS_KEY`).
- Added `app/page.tsx` (redirect to `/clarity-mirror`) and this README.
- The consent screen's privacy link now points to the live site
  (`https://ar-ascendancy.com/datenschutz/` and `/en/privacy-policy/`), because the privacy pages
  are no longer in this project.
- Page title of the root layout changed to "Clarity Mirror | A.R. ASCENDANCY".
- Removed Version 2 after Version 1 was approved.
- `noindex` and `no-referrer` headers kept.

Screens were compared with the original project at 1440 px and 390 px: identical.
