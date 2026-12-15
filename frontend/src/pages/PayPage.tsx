import { useEffect, useState } from 'react';
import { getTicket, type TicketStatus, type TicketView } from '../api/client';
import { QrCode } from '../components/QrCode';
import { formatCentavos } from '../money';
import { subscribeToTicket, type TicketRow } from '../realtime/ticketChannel';

interface Props {
  ticketId: string;
  subscribe?: (ticketId: string, onRow: (row: TicketRow) => void) => () => void;
}

export function PayPage({ ticketId, subscribe = subscribeToTicket }: Props) {
  const [view, setView] = useState<TicketView | null>(null);
  const [live, setLive] = useState<{ status: TicketStatus; total: number } | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    // Listen first, then load once, so a confirmation that lands in between is not missed.
    const stop = subscribe(ticketId, (row) => {
      if (row.id !== ticketId) return;
      setLive({ status: row.status, total: row.total_centavos });
    });
    getTicket(ticketId)
      .then((v) => {
        if (active) setView(v);
      })
      .catch((e: unknown) => {
        if (active) setError(e instanceof Error ? e.message : 'Algo salió mal. Inténtalo de nuevo en un momento.');
      });
    return () => {
      active = false;
      stop();
    };
  }, [ticketId, subscribe]);

  if (error) {
    return (
      <main>
        <p role="alert">{error}</p>
        <a href="#/">Volver a vender</a>
      </main>
    );
  }
  if (!view) return <main><p>Cargando cobro…</p></main>;

  const status = live?.status ?? view.ticket.status;
  const totalDisplay = live ? formatCentavos(live.total) : view.ticket.total_display;

  if (status === 'confirmed') {
    return (
      <main className="paid">
        <h1>Pago recibido</h1>
        <p>
          Se cobraron <strong>{totalDisplay}</strong> a nombre de {view.ticket.cashier_name}.
        </p>
        <a className="button" href="#/">Nuevo cobro</a>
      </main>
    );
  }
  if (status === 'cancelled') {
    return (
      <main>
        <h1>Cobro cancelado</h1>
        <a className="button" href="#/">Nuevo cobro</a>
      </main>
    );
  }
  return (
    <main className="pay">
      <h1>
        Cobrar <strong>{totalDisplay}</strong>
      </h1>
      <p>Muestra este código al cliente. Se pagará desde la app de su banco.</p>
      {view.payment && <QrCode value={view.payment.qr_string} />}
      <p aria-live="polite">Esperando el pago…</p>
    </main>
  );
}
