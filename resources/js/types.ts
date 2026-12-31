export type DayKind = 'period' | 'predicted' | 'fertile' | 'plain';

export interface Entry {
    flow: number;
    pain: number;
    relief: boolean;
    symptoms: string[];
    moods: string[];
    note: string;
}

export interface SummaryRow {
    label: string;
    value: string;
}

export interface DayOption {
    date: string;
    weekday: string;
    number: number;
    label: string;
}

export interface Vocab {
    flow: string[];
    flow_hints: string[];
    pain: string[];
    symptoms: string[];
    moods: string[];
    period_flow: number;
}

export interface Toast {
    message: string;
    undo: boolean;
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        flashDataType: {
            toast?: Toast;
        };
        sharedPageProps: {
            vocab: Vocab;
        };
    }
}

export interface PeriodDay {
    date: string;
    label: string;
    long: string;
    flow: number;
    symptoms: string[];
    moods: string[];
}

export interface EditablePeriod {
    id: number;
    start: string;
    end: string | null;
    min_start: string;
    max_end: string;
    range: string;
    note: string;
    typical_flows: number[];
    days: PeriodDay[];
}
