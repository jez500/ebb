import type { DayKind } from '@/types';

/** Bar fill for each flow level, as a percentage of the full height. */
export const FILL = [0, 22, 40, 60, 80, 100];

export interface BarColours {
    flow: string;
    plain: string;
    empty: string;
    fertile: string;
}

export interface Bar {
    height: number;
    background: string;
    border: string;
}

/** Sizes one day's bar. Taller bars mean heavier flow; an outlined bar is a likely period day. */
export function bar(kind: DayKind, flow: number, max: number, colours: BarColours): Bar {
    switch (kind) {
        case 'period':
            return {
                height: Math.round((max * (flow ? FILL[flow] : 40)) / 100),
                background: flow ? colours.flow : colours.empty,
                border: 'transparent',
            };
        case 'predicted':
            return { height: Math.round(max * 0.5), background: 'transparent', border: colours.flow };
        case 'fertile':
            return { height: Math.round(max * 0.24), background: colours.fertile, border: 'transparent' };
        default:
            return { height: Math.round(max * 0.13), background: colours.plain, border: 'transparent' };
    }
}
