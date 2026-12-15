import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ClosePage } from '../src/pages/ClosePage';
import type { DaySnapshot } from '../src/api/client';

const getBusinessDay = vi.fn();
const closeBusinessDay = vi.fn();
const listClosedDays = vi.fn();
vi.mock('../src/api/client', async (orig) => ({
  ...(await orig<typeof import('../src/api/client')>()),
  getBusinessDay: () => getBusinessDay(),
  closeBusinessDay: (id: string) => closeBusinessDay(id),
  listClosedDays: () => listClosedDays(),
}));

const base: DaySnapshot = {
  business_day_id: 'day-1',
  status: 'open',
  collected_count: 4,
  collected_centavos: 36000,
  collected_display: '$360.00',
  missing_count: 2,
  missing_centavos: 18000,
  missing_display: '$180.00',
  balanced: true,
  cashiers: [{ cashier_name: 'Ana', collected_count: 4, collected_centavos: 36000, missing_count: 2, missing_centavos: 18000 }],
  exceptions: [{ num_ref: '0001001', amount_centavos: 4500, amount_display: '$45.00', reason: 'cancelled_ticket', message: 'Llegó un pago de $45.00 para el cobro 0001001, que ya estaba cancelado.' }],
};

describe('ClosePage', () => {
  beforeEach(() => {
    getBusinessDay.mockReset().mockResolvedValue(base);
    closeBusinessDay.mockReset().mockResolvedValue({ ...base, status: 'closed' });
    listClosedDays.mockReset().mockResolvedValue({ days: [{ business_day_id: 'old-1', closed_at: '2026-11-22T23:10:00Z', collected_centavos: 100, collected_display: '$1.00', missing_centavos: 0, missing_display: '$0.00' }] });
  });

  it('shows the unpaid warning before any close request is sent', async () => {
    render(<ClosePage />);
    expect(await screen.findByRole('alert')).toHaveTextContent(/2 cobros sin pagar/i);
    expect(screen.getByRole('alert')).toHaveTextContent('$180.00');
    expect(screen.getByRole('button', { name: /cerrar el día/i })).toBeEnabled();
    expect(closeBusinessDay).not.toHaveBeenCalled();
  });

  it('shows no warning when nothing is unpaid', async () => {
    getBusinessDay.mockResolvedValue({ ...base, missing_count: 0, missing_centavos: 0, missing_display: '$0.00' });
    render(<ClosePage />);
    await screen.findByText('$360.00');
    expect(screen.queryByRole('alert')).toBeNull();
  });

  it('shows collected, missing, per-cashier totals and exceptions', async () => {
    render(<ClosePage />);
    expect(await screen.findByText('$360.00')).toBeInTheDocument();
    expect(screen.getByText('Ana')).toBeInTheDocument();
    expect(screen.getByText(/que ya estaba cancelado/i)).toBeInTheDocument();
  });

  it('closes the day it previewed and shows the closed summary', async () => {
    render(<ClosePage />);
    fireEvent.click(await screen.findByRole('button', { name: /cerrar el día/i }));
    expect(await screen.findByText(/día cerrado/i)).toBeInTheDocument();
    expect(closeBusinessDay).toHaveBeenCalledWith('day-1');
    expect(screen.queryByRole('button', { name: /cerrar el día/i })).toBeNull();
  });

  it('lists previous closes', async () => {
    render(<ClosePage />);
    expect(await screen.findByRole('heading', { name: /cierres anteriores/i })).toBeInTheDocument();
    expect(screen.getByRole('link', { name: /\$1\.00/ })).toHaveAttribute('href', '#/cierre/old-1');
  });

  it('shows a Spanish next step when the close fails', async () => {
    closeBusinessDay.mockRejectedValue(new Error('Ese día ya no está abierto. Recarga el cierre para ver el día actual.'));
    render(<ClosePage />);
    fireEvent.click(await screen.findByRole('button', { name: /cerrar el día/i }));
    expect(await screen.findByText(/ya no está abierto/i)).toBeInTheDocument();
  });
});
