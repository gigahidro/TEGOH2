---
name: impeccable-audit
description: >-
  Deterministic design audit and critique skill. Eliminates AI slop tropes, enforces
  visual hierarchy, spacing discipline, typography rigor, and component purity.
---

# Impeccable Design Audit & Anti-Slop Rules

Use this skill to audit, critique, and refactor any user interface in the application to ensure it looks like human-crafted, tier-1 production software (Stripe, Linear, Cal.com, Apple, Vercel) instead of generic AI-generated templates.

## 1. Zero AI-Slop Manifest
- **No Emojis in Professional UI**: Never put decorative emojis (🗓️, 📚, 👆, 🌟, 🏖️, ⚡, 🧹, 👤, ☕, 💾) inside navigation tabs, page titles, section headings, action buttons, or status badges. Replace with subtle, single-color SVG icons (Heroicons/Lucide) or let crisp typography stand alone.
- **No Toy-like Bubble Borders**: Avoid indiscriminate `rounded-3xl` on every standard container, table, or card. Use disciplined, purposeful radii:
  - `rounded-lg` (8px) for buttons, inputs, chips, badges.
  - `rounded-xl` (12px) for cards and modals.
  - `rounded-2xl` (16px) only for primary hero surfaces or large feature blocks.
- **Kill Nested Card-in-Card Syndrome**: Don't wrap a card inside a card inside a card with identical white backgrounds and gray borders. Use divider lines (`divide-y divide-slate-100`), subtle contrast (`bg-slate-50` vs `bg-white`), or whitespace for separation.
- **No Redundant Patronizing Copy**: Do not explain obvious UI controls with tutorial text (e.g., "Klik kotak di bawah ini untuk mengaktifkan jam Anda"). Keep instructional microcopy concise, professional, and contextual.

## 2. Spacing & Spatial Rhythm
- Stick to strict 8pt grid intervals (`p-3`, `p-4`, `p-6`, `gap-3`, `gap-4`, `gap-6`).
- Maximize useful data density without feeling cramped. Timesheet grids, calendars, and tables should be compact, legible, and scannable.

## 3. Visual States & Feedback
- Hover, focus, and active states must be crisp: `hover:bg-slate-50 transition-colors`, `focus:ring-2 focus:ring-[#355982] focus:ring-offset-1`.
- Disabled states must clearly communicate uneditable state (`cursor-not-allowed opacity-60`) with helpful native tooltips.
