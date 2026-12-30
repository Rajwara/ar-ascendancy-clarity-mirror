import type { Metadata } from "next";
import ClarityMirror from "@/components/clarity/ClarityMirror";

/* ─── Clarity Mirror demo (27 Dec 2026) ──────────────────────────────────────────────
   Clickable demo of the private client area for the call on 28 Dec. Not linked in the menu,
   noindex, sample data only.
   Files: components/clarity/ClarityMirror.tsx, lib/clarity-ui.ts (texts), lib/clarity-demo.ts
   (sample data), app/clarity-mirror/clarity.css. */

export const metadata: Metadata = { title: "Clarity Mirror (Demo) | A.R. ASCENDANCY", robots: { index: false, follow: false } };

export default function Page() {
  return <ClarityMirror />;
}
