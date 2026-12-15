import { createClient, type SupabaseClient } from '@supabase/supabase-js';
import type { TicketStatus } from '../api/client';

export interface TicketRow {
  id: string;
  status: TicketStatus;
  total_centavos: number;
}

const STATUSES: readonly string[] = ['awaiting_payment', 'confirmed', 'cancelled'];

let client: SupabaseClient | null = null;

function getClient(): SupabaseClient | null {
  const url = import.meta.env.VITE_SUPABASE_URL;
  const key = import.meta.env.VITE_SUPABASE_ANON_KEY;
  if (!url || !key) return null;
  client ??= createClient(url, key, { auth: { persistSession: false } });
  return client;
}

function parseRow(value: unknown): TicketRow | null {
  const r = value as Partial<TicketRow> | null;
  if (r && typeof r.id === 'string' && typeof r.status === 'string' && STATUSES.includes(r.status) && typeof r.total_centavos === 'number') {
    return { id: r.id, status: r.status, total_centavos: r.total_centavos };
  }
  return null;
}

/**
 * Listens to UPDATEs of one ticket row (contracts/realtime.md). Read-only: the browser never writes to Supabase.
 * Returns the function that stops listening.
 */
export function subscribeToTicket(ticketId: string, onRow: (row: TicketRow) => void): () => void {
  const supabase = getClient();
  if (!supabase) return () => undefined;

  const channel = supabase
    .channel(`ticket-${ticketId}`)
    .on('postgres_changes', { event: 'UPDATE', schema: 'public', table: 'ticket', filter: `id=eq.${ticketId}` }, (payload) => {
      const row = parseRow(payload.new);
      if (row && row.id === ticketId) onRow(row);
    })
    .subscribe();

  return () => {
    void supabase.removeChannel(channel);
  };
}
