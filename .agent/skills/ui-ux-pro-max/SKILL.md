---
name: ui-ux-pro-max
description: >-
  Systematic UI/UX design skill for selecting palettes, typography hierarchy, layout rhythm,
  and high-polish component standards tailored to TEGOH.
---

# UI UX Pro Max: Design System & Visual Architecture

Enforce an intentional, cohesive design system across all application pages.

## 1. Color Palette System for TEGOH
- **Primary Brand**: `#355982` (Deep Navy). Use for primary brand actions, active segmented tab pills, and prominent headers.
- **Primary Hover/Active**: `#264263` (Darker Navy) for hover, `#1d324b` for active presses.
- **Neutrals (Slate)**:
  - Surface: `#F8FAFC` (Page background), `#FFFFFF` (Cards & Tables).
  - Borders: `border-slate-200` (Subtle boundary), `border-slate-300` (Interactive inputs).
  - Text Primary: `text-slate-900` (Headings, primary data).
  - Text Secondary: `text-slate-600` (Descriptions, body text).
  - Text Muted: `text-slate-400` / `text-slate-500` (Meta info, captions, timestamps).
- **Semantics**:
  - Success / Available: `emerald-600` text, `emerald-50` background, `emerald-200` border.
  - Warning: `amber-600`, `amber-50`, `border-amber-200`.
  - Neutral / Inactive: `slate-500`, `slate-100`, `border-slate-200`.

## 2. Typography Hierarchy
- **Page Titles**: `text-xl sm:text-2xl font-bold text-slate-900 tracking-tight`.
- **Section / Card Headers**: `text-sm font-semibold text-slate-900`.
- **Meta / Overline Labels**: `text-[11px] font-semibold text-slate-500 uppercase tracking-wider`.
- **Body / Descriptive**: `text-xs sm:text-sm text-slate-600 leading-normal`.

## 3. Component Architecture
- **Segmented Controls**: Sleek container with `bg-slate-100 p-1 rounded-lg`, active tab has `bg-white shadow-xs text-slate-900 font-medium`, inactive has `text-slate-600 hover:text-slate-900`.
- **Buttons**:
  - Primary: `bg-[#355982] hover:bg-[#264263] text-white text-xs sm:text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-xs`.
  - Secondary/Ghost: `bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold px-3.5 py-2 rounded-lg transition`.
- **Tables & Grids**: Minimalist borders, no double-borders, clean alignment, fixed headers where needed.
