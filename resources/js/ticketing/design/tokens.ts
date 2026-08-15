/**
 * Design tokens ported from the approved UI mockup (tmp/ui/ui.dc.html).
 * Colors are OKLCH, matching the mockup exactly. The actual OKLCH values
 * live in `tailwind.config.js` (theme.extend.colors) — this file's job is
 * to be the single place that maps a semantic "kind" (tone/pill/status/log
 * action) to the literal Tailwind class string that applies it, so that
 * mapping only ever changes in one place. Tailwind's JIT content scanner
 * needs whole class names as literal text, so these are static lookup
 * tables, not interpolated strings.
 */

export type ToneKind = 'amber' | 'green' | 'red' | 'neutral';

const TONE_CLASSES: Record<ToneKind, string> = {
    amber: 'bg-tone-amber-bg text-tone-amber-fg border-tone-amber-bd',
    green: 'bg-tone-green-bg text-tone-green-fg border-tone-green-bd',
    red: 'bg-tone-red-bg text-tone-red-fg border-tone-red-bd',
    neutral: 'bg-tone-neutral-bg text-tone-neutral-fg border-tone-neutral-bd',
};

const TONE_CLASSES_SOLID: Record<ToneKind, string> = {
    amber: 'bg-tone-amber-solid-bg text-tone-amber-solid-fg border-tone-amber-solid-bd',
    green: 'bg-tone-green-solid-bg text-tone-green-solid-fg border-tone-green-solid-bd',
    red: 'bg-tone-red-solid-bg text-tone-red-solid-fg border-tone-red-solid-bd',
    neutral: 'bg-tone-neutral-solid-bg text-tone-neutral-solid-fg border-tone-neutral-solid-bd',
};

/** Border + background + text color classes for a tone. Pair with `.badge` or a border-carrying utility class for shape. */
export function tone(kind: ToneKind, solid = false): string {
    return solid ? TONE_CLASSES_SOLID[kind] : TONE_CLASSES[kind];
}

/** Matches the button-group "selected pill" look used for nav/filters. Pair with `.nav-pill` / `.filter-pill` for shape. */
export function pill(on: boolean): string {
    return on
        ? 'bg-accent-soft text-accent-soft-fg border-accent-soft-border font-semibold'
        : 'bg-white text-ink border-card-border font-normal';
}

/** Matches the segmented-control "selected chip" look used for view toggles. */
export function chip(on: boolean): string {
    return on ? 'bg-white text-txt font-semibold shadow-sm' : 'bg-transparent text-muted font-normal';
}

export type TicketStatusValue = 'pending' | 'dispatching' | 'dispatched' | 'rejected' | 'dispatch_failed';

const STATUS_MAP: Record<TicketStatusValue, { label: string; kind: ToneKind; glyph: string }> = {
    pending: { label: 'در انتظار', kind: 'amber', glyph: '●' },
    dispatching: { label: 'در حال ارسال', kind: 'amber', glyph: '↻' },
    dispatched: { label: 'ارسال شده', kind: 'green', glyph: '✓' },
    rejected: { label: 'رد شده', kind: 'red', glyph: '✕' },
    dispatch_failed: { label: 'خطا در ارسال', kind: 'red', glyph: '!' },
};

/**
 * status.label() + currentStep.name, composed here — the backend keeps the
 * status column level-agnostic (CLAUDE.md §4.6), the presentation layer
 * composes the informative label.
 */
export function statusView(status: TicketStatusValue, stepName?: string | null): { label: string; glyph: string; classes: string } {
    const meta = STATUS_MAP[status] ?? STATUS_MAP.pending;
    const label = stepName ? `${meta.label} — ${stepName}` : meta.label;
    return { label, glyph: meta.glyph, classes: tone(meta.kind) };
}

export type LogActionValue = 'created' | 'approved' | 'rejected' | 'dispatch_queued' | 'dispatch_succeeded' | 'dispatch_failed';

const LOG_ACTION_MAP: Record<LogActionValue, { label: string; kind: ToneKind; glyph: string }> = {
    created: { label: 'ثبت شد', kind: 'neutral', glyph: '↑' },
    approved: { label: 'تأیید شد', kind: 'green', glyph: '✓' },
    rejected: { label: 'رد شد', kind: 'red', glyph: '✕' },
    dispatch_queued: { label: 'در صف ارسال', kind: 'neutral', glyph: '…' },
    dispatch_succeeded: { label: 'ارسال شد', kind: 'green', glyph: '→' },
    dispatch_failed: { label: 'ناموفق', kind: 'red', glyph: '!' },
};

export function logActionView(action: LogActionValue): { label: string; glyph: string; classes: string } {
    const meta = LOG_ACTION_MAP[action] ?? LOG_ACTION_MAP.created;
    return { label: meta.label, glyph: meta.glyph, classes: tone(meta.kind) };
}

/** Persian digit formatting, matching the mockup's `fa()` helper. */
export function faDigits(n: number | string): string {
    return String(n).replace(/[0-9]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[+d]);
}
