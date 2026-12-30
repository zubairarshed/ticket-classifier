// resources/js/types/ticket.ts
export type TicketStatus = 'pending' | 'classified' | 'needs_review' | 'failed';

export interface Ticket {
    id: number;
    customer_email: string;
    subject: string;
    body: string;
    status: TicketStatus;
    category: string | null;
    priority: string | null;
    sentiment: string | null;
    ai_confidence: number | null;
    ai_summary: string | null;
    assigned_team: string | null;
    error: string | null;
    manually_corrected: boolean;
    classified_at: string | null;
    created_at: string;
}

export interface Paginated<T> {
    data: T[];
    links: { first: string | null; last: string | null; prev: string | null; next: string | null };
    meta: { current_page: number; last_page: number; from: number | null; to: number | null; total: number };
}