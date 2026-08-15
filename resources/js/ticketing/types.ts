export interface ChainStep {
    order: number;
    name: string;
    state: 'done' | 'current' | 'upcoming' | 'rejected';
}
