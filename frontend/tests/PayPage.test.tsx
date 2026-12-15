import { act, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { PayPage } from '../src/pages/PayPage';
import type { TicketView } from '../src/api/client';
import type { TicketRow } from '../src/realtime/ticketChannel';

const getTicket = vi.fn();
vi.mock('../src/api/client', async (orig) => ({
  ...(await orig<typeof import('../src/api/client')>()),
  getTicket: (id: string) => getTicket(id),
}));
vi.mock('../src/components/QrCode', () => ({ QrCode: ({ value }: { value: string }) => <div data-testid="qr">{value}</div> }));

const awaiting: TicketView = {
  ticket: { id: 't1', status: 'awaiting_payment', cashier_name: 'Ana', lines: [], total_centavos: 9000, total_display: '$90.00' },
  payment: { qr_string: '{"qr":1}', num_ref: '0001234', expires_at: '2099-01-01T00:00:00Z' },
};

describe('PayPage', () => {
  let push: (row: TicketRow) => void;
  const unsubscribe = vi.fn();
  const subscribe = vi.fn((_id: string, onRow: (row: TicketRow) => void) => {
    push = onRow;
    return unsubscribe;
  });

  beforeEach(() => {
    getTicket.mockReset();
    subscribe.mockClear();
    unsubscribe.mockClear();
  });

  it('shows the QR and the exact total while awaiting payment', async () => {
    getTicket.mockResolvedValue(awaiting);
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    expect(await screen.findByTestId('qr')).toHaveTextContent('{"qr":1}');
    expect(screen.getByText('$90.00')).toBeInTheDocument();
    expect(subscribe).toHaveBeenCalledWith('t1', expect.any(Function));
  });

  it('shows paid when a realtime update confirms this ticket', async () => {
    getTicket.mockResolvedValue(awaiting);
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    await screen.findByTestId('qr');

    act(() => push({ id: 't1', status: 'confirmed', total_centavos: 9000 }));

    expect(await screen.findByText(/pago recibido/i)).toBeInTheDocument();
    expect(screen.queryByTestId('qr')).toBeNull();
  });

  it('ignores updates for other tickets', async () => {
    getTicket.mockResolvedValue(awaiting);
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    await screen.findByTestId('qr');

    act(() => push({ id: 'other', status: 'confirmed', total_centavos: 9000 }));

    expect(screen.queryByText(/pago recibido/i)).toBeNull();
    expect(screen.getByTestId('qr')).toBeInTheDocument();
  });

  it('shows paid when the ticket was already confirmed before the channel attached', async () => {
    getTicket.mockResolvedValue({ ticket: { ...awaiting.ticket, status: 'confirmed' } });
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    expect(await screen.findByText(/pago recibido/i)).toBeInTheDocument();
  });

  it('shows a Spanish next step when the ticket cannot be loaded', async () => {
    getTicket.mockRejectedValue(Object.assign(new Error('x'), { code: 'not_found', message: 'No encontramos lo que buscas. Revisa el enlace o vuelve al inicio.' }));
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    expect(await screen.findByRole('alert')).toHaveTextContent(/no encontramos/i);
  });

  it('stops listening when the screen closes', async () => {
    getTicket.mockResolvedValue(awaiting);
    const { unmount } = render(<PayPage ticketId="t1" subscribe={subscribe} />);
    await screen.findByTestId('qr');
    unmount();
    expect(unsubscribe).toHaveBeenCalled();
  });
});
