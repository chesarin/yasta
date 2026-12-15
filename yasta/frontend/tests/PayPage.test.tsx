import { act, fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { PayPage } from '../src/pages/PayPage';
import type { TicketView } from '../src/api/client';
import type { TicketRow } from '../src/realtime/ticketChannel';

const getTicket = vi.fn();
const cancelTicket = vi.fn();
const newPaymentCode = vi.fn();
const refreshPayment = vi.fn();
vi.mock('../src/api/client', async (orig) => ({
  ...(await orig<typeof import('../src/api/client')>()),
  getTicket: (id: string) => getTicket(id),
  cancelTicket: (id: string) => cancelTicket(id),
  newPaymentCode: (id: string, key: string) => newPaymentCode(id, key),
  refreshPayment: (id: string) => refreshPayment(id),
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
    cancelTicket.mockReset();
    newPaymentCode.mockReset();
    refreshPayment.mockReset();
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

  it('cancels an unpaid ticket', async () => {
    getTicket.mockResolvedValue(awaiting);
    cancelTicket.mockResolvedValue({ ticket: { ...awaiting.ticket, status: 'cancelled' } });
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    fireEvent.click(await screen.findByRole('button', { name: /cancelar cobro/i }));
    expect(await screen.findByRole('heading', { name: /cobro cancelado/i })).toBeInTheDocument();
    expect(cancelTicket).toHaveBeenCalledWith('t1');
  });

  it('replaces the QR on the same ticket', async () => {
    getTicket.mockResolvedValue(awaiting);
    newPaymentCode.mockResolvedValue({ payment: { qr_string: '{"qr":2}', num_ref: '0009999', expires_at: '2099-01-01T00:10:00Z' } });
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    fireEvent.click(await screen.findByRole('button', { name: /nuevo código qr/i }));
    expect(await screen.findByText('{"qr":2}')).toBeInTheDocument();
    expect(newPaymentCode).toHaveBeenCalledWith('t1', expect.any(String));
  });

  it('reuses the same key when a failed replacement is retried', async () => {
    getTicket.mockResolvedValue(awaiting);
    newPaymentCode.mockRejectedValueOnce(new Error('No hay conexión con el servidor. Revisa la red e inténtalo de nuevo.'));
    newPaymentCode.mockResolvedValueOnce({ payment: { qr_string: '{"qr":2}', num_ref: '0009999', expires_at: '2099-01-01T00:10:00Z' } });
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    fireEvent.click(await screen.findByRole('button', { name: /nuevo código qr/i }));
    expect(await screen.findByRole('alert')).toHaveTextContent(/no hay conexión/i);
    fireEvent.click(screen.getByRole('button', { name: /nuevo código qr/i }));
    await screen.findByText('{"qr":2}');
    expect(newPaymentCode.mock.calls[1]?.[1]).toBe(newPaymentCode.mock.calls[0]?.[1]);
  });

  it('checks the payment by hand and shows paid when Pey reports it', async () => {
    getTicket.mockResolvedValue(awaiting);
    refreshPayment.mockResolvedValue({ ticket: { ...awaiting.ticket, status: 'confirmed' } });
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    fireEvent.click(await screen.findByRole('button', { name: /revisar pago/i }));
    expect(await screen.findByText(/pago recibido/i)).toBeInTheDocument();
  });

  it('says when the check finds nothing yet', async () => {
    getTicket.mockResolvedValue(awaiting);
    refreshPayment.mockResolvedValue(awaiting);
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    fireEvent.click(await screen.findByRole('button', { name: /revisar pago/i }));
    expect(await screen.findByText(/todavía no vemos el pago/i)).toBeInTheDocument();
  });

  it('shows an expired notice and keeps the new-QR button', async () => {
    getTicket.mockResolvedValue({ ...awaiting, payment: { qr_string: "{}", num_ref: "0001234", expires_at: '2000-01-01T00:00:00Z' } });
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    expect(await screen.findByText(/el código venció/i)).toBeInTheDocument();
    expect(screen.getByRole('button', { name: /nuevo código qr/i })).toBeInTheDocument();
  });

  it('shows the Spanish next step when an action fails', async () => {
    getTicket.mockResolvedValue(awaiting);
    refreshPayment.mockRejectedValue(new Error('No pudimos revisar el pago. Espera un momento e inténtalo de nuevo.'));
    render(<PayPage ticketId="t1" subscribe={subscribe} />);
    fireEvent.click(await screen.findByRole('button', { name: /revisar pago/i }));
    expect(await screen.findByRole('alert')).toHaveTextContent(/no pudimos revisar el pago/i);
  });
});
