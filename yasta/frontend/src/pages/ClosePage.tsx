import { useEffect, useState } from 'react';
import { closeBusinessDay, getBusinessDay, getClose, listClosedDays, type ClosedDayRow, type DaySnapshot } from '../api/client';
import { CloseSummary } from '../components/CloseSummary';

const FALLBACK = 'Algo salió mal. Inténtalo de nuevo en un momento.';

/** With `closedDayId` it shows that day's stored close. Otherwise it previews the open day and offers the close. */
export function ClosePage({ closedDayId }: { closedDayId?: string }) {
  const [day, setDay] = useState<DaySnapshot | null>(null);
  const [past, setPast] = useState<ClosedDayRow[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [justClosed, setJustClosed] = useState(false);

  useEffect(() => {
    let active = true;
    const load = closedDayId ? getClose(closedDayId) : getBusinessDay();
    load
      .then((d) => {
        if (active) setDay(d);
      })
      .catch((e: unknown) => {
        if (active) setError(e instanceof Error ? e.message : FALLBACK);
      });
    if (!closedDayId) {
      listClosedDays()
        .then((r) => {
          if (active) setPast(r.days);
        })
        .catch(() => undefined);
    }
    return () => {
      active = false;
    };
  }, [closedDayId]);

  async function close(id: string) {
    setError(null);
    setBusy(true);
    try {
      setDay(await closeBusinessDay(id));
      setJustClosed(true);
      listClosedDays()
        .then((r) => setPast(r.days))
        .catch(() => undefined);
    } catch (e) {
      setError(e instanceof Error ? e.message : FALLBACK);
    } finally {
      setBusy(false);
    }
  }

  const closed = day?.status === 'closed';

  return (
    <main>
      <p>
        <a href="#/">← Volver a vender</a>
      </p>
      <h1>{closed ? 'Día cerrado' : 'Cierre del día'}</h1>
      {justClosed && <p>Listo. Estas cifras ya no cambian.</p>}
      {!day && !error && <p>Cargando…</p>}

      {day && !closed && day.missing_count > 0 && (
        <p role="alert">
          Hay {day.missing_count === 1 ? '1 cobro sin pagar' : `${day.missing_count} cobros sin pagar`} por {day.missing_display}. Si cierras ahora,
          quedan como faltantes.
        </p>
      )}
      {day && <CloseSummary day={day} />}
      {day && !closed && (
        <button type="button" className="charge" disabled={busy} onClick={() => void close(day.business_day_id)}>
          {busy ? 'Cerrando…' : 'Cerrar el día'}
        </button>
      )}
      {error && <p>{error}</p>}

      {!closedDayId && past.length > 0 && (
        <>
          <h2>Cierres anteriores</h2>
          <ul>
            {past.map((p) => (
              <li key={p.business_day_id}>
                <a href={`#/cierre/${p.business_day_id}`}>
                  {new Date(p.closed_at).toLocaleString('es-MX')} · cobrado {p.collected_display} · sin pagar {p.missing_display}
                </a>
              </li>
            ))}
          </ul>
        </>
      )}
    </main>
  );
}
