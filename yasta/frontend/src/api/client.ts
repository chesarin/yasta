export interface Product {
  id: string;
  name: string;
  price_centavos: number;
  price_display: string;
}
export interface Cashier {
  id: string;
  name: string;
}
export interface ShopData {
  shop: { id: string; display_name: string };
  cashiers: Cashier[];
  products: Product[];
}
export interface ChargeLine {
  product_id: string;
  quantity: number;
}
export type TicketStatus = 'awaiting_payment' | 'confirmed' | 'cancelled';
export interface TicketView {
  ticket: {
    id: string;
    status: TicketStatus;
    cashier_name: string;
    lines: {
      product_name: string;
      quantity: number;
      unit_price_centavos: number;
      line_total_centavos: number;
      line_total_display: string;
    }[];
    total_centavos: number;
    total_display: string;
  };
  payment?: { qr_string: string; num_ref: string; expires_at: string };
}

/** An error whose message is already a Spanish sentence with a next step. */
export class ApiError extends Error {
  constructor(
    readonly code: string,
    message: string,
  ) {
    super(message);
  }
}

const NETWORK_MESSAGE = 'No hay conexión con el servidor. Revisa la red e inténtalo de nuevo.';

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  let response: Response;
  try {
    response = await fetch(path, init);
  } catch {
    throw new ApiError('network_error', NETWORK_MESSAGE);
  }
  const body: unknown = await response.json().catch(() => null);
  if (!response.ok) {
    const e = body as { code?: unknown; message?: unknown } | null;
    throw new ApiError(
      typeof e?.code === 'string' ? e.code : 'unexpected',
      typeof e?.message === 'string' ? e.message : 'Algo salió mal. Inténtalo de nuevo en un momento.',
    );
  }
  return body as T;
}

export function getShop(): Promise<ShopData> {
  return request<ShopData>('/api/shop');
}

export function createTicket(cashierId: string, lines: ChargeLine[], idempotencyKey: string): Promise<TicketView> {
  return request<TicketView>('/api/tickets', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Idempotency-Key': idempotencyKey },
    body: JSON.stringify({ cashier_id: cashierId, lines }),
  });
}

export function cancelTicket(id: string): Promise<TicketView> {
  return request<TicketView>(`/api/tickets/${encodeURIComponent(id)}/cancel`, { method: 'POST' });
}

export function newPaymentCode(id: string, idempotencyKey: string): Promise<{ payment: NonNullable<TicketView['payment']> }> {
  return request(`/api/tickets/${encodeURIComponent(id)}/payment-code`, {
    method: 'POST',
    headers: { 'Idempotency-Key': idempotencyKey },
  });
}

export function refreshPayment(id: string): Promise<TicketView> {
  return request<TicketView>(`/api/tickets/${encodeURIComponent(id)}/refresh-payment`, { method: 'POST' });
}

export function getTicket(id: string): Promise<TicketView> {
  return request<TicketView>(`/api/tickets/${encodeURIComponent(id)}`);
}

export interface CashierDay {
  cashier_name: string;
  collected_count: number;
  collected_centavos: number;
  missing_count: number;
  missing_centavos: number;
}
export interface DayException {
  num_ref: string | null;
  amount_centavos: number;
  amount_display: string;
  reason: string;
  message: string;
}
export interface DaySnapshot {
  business_day_id: string;
  status: 'open' | 'closed';
  collected_count: number;
  collected_centavos: number;
  collected_display: string;
  missing_count: number;
  missing_centavos: number;
  missing_display: string;
  balanced: boolean;
  cashiers: CashierDay[];
  exceptions: DayException[];
}
export interface ClosedDayRow {
  business_day_id: string;
  closed_at: string;
  collected_centavos: number;
  collected_display: string;
  missing_centavos: number;
  missing_display: string;
}

export function getBusinessDay(): Promise<DaySnapshot> {
  return request<DaySnapshot>('/api/business-day');
}

export function closeBusinessDay(businessDayId: string): Promise<DaySnapshot> {
  return request<DaySnapshot>('/api/business-day/close', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ business_day_id: businessDayId }),
  });
}

export function listClosedDays(): Promise<{ days: ClosedDayRow[] }> {
  return request<{ days: ClosedDayRow[] }>('/api/business-days');
}

export function getClose(businessDayId: string): Promise<DaySnapshot> {
  return request<DaySnapshot>(`/api/business-days/${encodeURIComponent(businessDayId)}/close`);
}
