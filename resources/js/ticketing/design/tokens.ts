/**
 * Design tokens ported from the approved UI mockup (tmp/ui/ui.dc.html).
 * Colors are OKLCH, matching the mockup exactly — this is the single
 * source of truth other components pull from, so the palette only ever
 * changes in one place.
 */

export const ACC = 'oklch(0.52 0.13 255)';
export const ACC_HOVER = 'oklch(0.42 0.13 255)';
export const MUTED = 'oklch(0.54 0.015 260)';
export const TXT = 'oklch(0.26 0.012 260)';
export const PAGE_BG = 'oklch(0.985 0.002 260)';
export const CARD_BORDER = 'oklch(0.9 0.006 260)';
export const INPUT_BORDER = 'oklch(0.86 0.008 260)';
export const DANGER = 'oklch(0.5 0.16 25)';

export type ToneKind = 'amber' | 'green' | 'red' | 'neutral';

export interface Tone {
    fg: string;
    bg: string;
    bd: string;
}

const TONES: Record<ToneKind, { fg: string; bg: string; bd: string; sfg: string; sbg: string; sbd: string }> = {
    amber: { fg: 'oklch(0.42 0.09 70)', bg: 'oklch(0.965 0.035 85)', bd: 'oklch(0.86 0.07 80)', sfg: '#fff', sbg: 'oklch(0.6 0.11 70)', sbd: 'oklch(0.53 0.11 70)' },
    green: { fg: 'oklch(0.4 0.09 155)', bg: 'oklch(0.96 0.03 155)', bd: 'oklch(0.86 0.06 155)', sfg: '#fff', sbg: 'oklch(0.48 0.11 155)', sbd: 'oklch(0.42 0.11 155)' },
    red: { fg: 'oklch(0.44 0.13 25)', bg: 'oklch(0.965 0.022 25)', bd: 'oklch(0.87 0.05 25)', sfg: '#fff', sbg: 'oklch(0.52 0.16 25)', sbd: 'oklch(0.46 0.16 25)' },
    neutral: { fg: 'oklch(0.42 0.012 260)', bg: 'oklch(0.96 0.005 260)', bd: 'oklch(0.9 0.006 260)', sfg: '#fff', sbg: 'oklch(0.42 0.012 260)', sbd: 'oklch(0.36 0.012 260)' },
};

export function tone(kind: ToneKind, solid = false): Tone {
    const t = TONES[kind];
    return solid ? { fg: t.sfg, bg: t.sbg, bd: t.sbd } : { fg: t.fg, bg: t.bg, bd: t.bd };
}

/** Matches the button-group "selected pill" look used for nav/filters. */
export function pill(on: boolean): Tone & { fw: string } {
    return on
        ? { bg: 'oklch(0.955 0.025 255)', fg: 'oklch(0.38 0.11 255)', bd: 'oklch(0.85 0.05 255)', fw: '600' }
        : { bg: '#fff', fg: 'oklch(0.4 0.012 260)', bd: 'oklch(0.9 0.006 260)', fw: '400' };
}

/** Matches the segmented-control "selected chip" look used for view toggles. */
export function chip(on: boolean): { bg: string; fg: string; fw: string; sh: string } {
    return on
        ? { bg: '#fff', fg: TXT, fw: '600', sh: '0 1px 2px oklch(0.3 0.02 260 / 0.12)' }
        : { bg: 'transparent', fg: MUTED, fw: '400', sh: 'none' };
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
export function statusView(status: TicketStatusValue, stepName?: string | null): Tone & { label: string; glyph: string } {
    const meta = STATUS_MAP[status] ?? STATUS_MAP.pending;
    const label = stepName ? `${meta.label} — ${stepName}` : meta.label;
    return { label, glyph: meta.glyph, ...tone(meta.kind) };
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

export function logActionView(action: LogActionValue): Tone & { label: string; glyph: string } {
    const meta = LOG_ACTION_MAP[action] ?? LOG_ACTION_MAP.created;
    return { label: meta.label, glyph: meta.glyph, ...tone(meta.kind) };
}

/** Persian digit formatting, matching the mockup's `fa()` helper. */
export function faDigits(n: number | string): string {
    return String(n).replace(/[0-9]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[+d]);
}
