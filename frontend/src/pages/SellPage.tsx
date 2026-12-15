import { useEffect, useRef, useState } from 'react';
import { ApiError, createTicket, getShop, type ChargeLine, type ShopData } from '../api/client';
import { Basket } from '../components/Basket';

export function SellPage() {
  const [shop, setShop] = useState<ShopData | null>(null);
  const [cashierId, setCashierId] = useState<string>('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  // The same charge keeps the same key, so a retry after a dropped connection never creates a second ticket.
  const attempt = useRef<{ fingerprint: string; key: string } | null>(null);

  useEffect(() => {
    let active = true;
    getShop()
      .then((s) => {
        if (active) setShop(s);
      })
      .catch((e: unknown) => {
        if (active) setError(e instanceof Error ? e.message : 'Algo salió mal. Inténtalo de nuevo en un momento.');
      });
    return () => {
      active = false;
    };
  }, []);

  async function charge(lines: ChargeLine[]) {
    setError(null);
    setBusy(true);
    const fingerprint = JSON.stringify({ cashierId, lines });
    if (attempt.current?.fingerprint !== fingerprint) {
      attempt.current = { fingerprint, key: crypto.randomUUID() };
    }
    try {
      const created = await createTicket(cashierId, lines, attempt.current.key);
      attempt.current = null;
      window.location.hash = `#/cobro/${created.ticket.id}`;
    } catch (e) {
      setError(e instanceof ApiError || e instanceof Error ? e.message : 'Algo salió mal. Inténtalo de nuevo en un momento.');
    } finally {
      setBusy(false);
    }
  }

  if (!shop) {
    return <main>{error ? <p role="alert">{error}</p> : <p>Cargando tienda…</p>}</main>;
  }
  return (
    <main>
      <h1>{shop.shop.display_name}</h1>
      <p>
        <a href="#/cierre">Cierre del día</a>
      </p>
      <label>
        Cajero
        <select value={cashierId} onChange={(e) => setCashierId(e.target.value)}>
          <option value="">Elige tu nombre</option>
          {shop.cashiers.map((c) => (
            <option key={c.id} value={c.id}>
              {c.name}
            </option>
          ))}
        </select>
      </label>
      <Basket
        products={shop.products}
        busy={busy}
        chargeDisabledReason={cashierId === '' ? 'Elige tu nombre antes de cobrar.' : undefined}
        onCharge={(lines) => void charge(lines)}
      />
      {error && <p role="alert">{error}</p>}
    </main>
  );
}
