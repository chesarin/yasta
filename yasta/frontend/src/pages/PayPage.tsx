import { useEffect, useRef, useState } from 'react';
import { cancelTicket, getTicket, newPaymentCode, refreshPayment, type TicketStatus, type TicketView } from '../api/client';
import { QrCode } from '../components/QrCode';
import { formatCentavos } from '../money';
import { subscribeToTicket, type TicketRow } from '../realtime/ticketChannel';

interface Props {
  ticketId: string;
  subscribe?: (ticketId: string, onRow: (row: TicketRow) => void) => () => void;
}

const FALLBACK = 'Algo salió mal. Inténtalo de nuevo en un momento.';

export function PayPage({ ticketId, subscribe = subscribeToTicket }: Props) {
  const [view, setView] = useState<TicketView | null>(null);
  const [live, setLive] = useState<{ status: TicketStatus; total: number } | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [now, setNow] = useState(() => Date.now());
  // A failed "Nuevo código QR" is retried with the same key, so it can never issue two codes.
  const reissueKey = useRef<string | null>(null);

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
        if (active) setError(e instanceof Error ? e.message : FALLBACK);
      });
    return () => {
      active = false;
      stop();
    };
  }, [ticketId, subscribe]);

  const expiresAt = view?.payment ? Date.parse(view.payment.expires_at) : null;
  useEffect(() => {
    if (expiresAt === null || expiresAt <= Date.now()) return;
    const timer = setTimeout(() => setNow(Date.now()), expiresAt - Date.now() + 50);
    return () => clearTimeout(timer);
  }, [expiresAt]);

  async function act(action: () => Promise<void>) {
    setError(null);
    setNotice(null);
    setBusy(true);
    try {
      await action();
    } catch (e) {
      setError(e instanceof Error ? e.message : FALLBACK);
    } finally {
      setBusy(false);
    }
  }

  const cancel = () =>
    act(async () => {
      setView(await cancelTicket(ticketId));
      setLive(null);
    });

  const reissue = () =>
    act(async () => {
      reissueKey.current ??= crypto.randomUUID();
      const { payment } = await newPaymentCode(ticketId, reissueKey.current);
      reissueKey.current = null;
      setView((v) => (v ? { ...v, payment } : v));
      setNow(Date.now());
    });

  const check = () =>
    act(async () => {
      const fresh = await refreshPayment(ticketId);
      setView(fresh);
      setLive(null);
      if (fresh.ticket.status === 'awaiting_payment') {
        setNotice('Todavía no vemos el pago. Espera unos segundos e inténtalo de nuevo.');
      }
    });

  if (!view) {
    return (
      <main>
        {error ? (
          <>
            <p role="alert">{error}</p>
            <a href="#/">Volver a vender</a>
          </>
        ) : (
          <p>Cargando cobro…</p>
        )}
      </main>
    );
  }

  const status = live?.status ?? view.ticket.status;
  const totalDisplay = live ? formatCentavos(live.total) : view.ticket.total_display;

  if (status === 'confirmed') {
    return (
      <main className="paid">
        <h1>Pago recibido</h1>
        <p>
          Se cobraron <strong>{totalDisplay}</strong> a nombre de {view.ticket.cashier_name}.
        </p>
        <a className="button" href="#/">
          Nuevo cobro
        </a>
      </main>
    );
  }
  if (status === 'cancelled') {
    return (
      <main>
        <h1>Cobro cancelado</h1>
        <a className="button" href="#/">
          Nuevo cobro
        </a>
      </main>
    );
  }

  const expired = expiresAt !== null && expiresAt <= now;
  return (
    <main className="pay">
      <h1>
        Cobrar <strong>{totalDisplay}</strong>
      </h1>
      {view.payment && (
        <>
          <p>Muestra este código al cliente. Se pagará desde la app de su banco.</p>
          <QrCode value={view.payment.qr_string} />
          {expired && <p>El código venció. Genera uno nuevo para el mismo cobro.</p>}
        </>
      )}
      <p aria-live="polite">Esperando el pago…</p>
      {notice && <p>{notice}</p>}
      {error && <p role="alert">{error}</p>}
      <div className="actions">
        <button type="button" disabled={busy} onClick={() => void check()}>
          Revisar pago
        </button>
        <button type="button" disabled={busy} onClick={() => void reissue()}>
          Nuevo código QR
        </button>
        <button type="button" disabled={busy} onClick={() => void cancel()}>
          Cancelar cobro
        </button>
      </div>
    </main>
  );
}
