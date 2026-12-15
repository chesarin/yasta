import { useState } from 'react';
import type { ChargeLine, Product } from '../api/client';
import { formatCentavos } from '../money';

interface Line {
  productId: string;
  name: string;
  /** Copied when the line was added. Later catalog changes do not touch it. */
  unitPriceCentavos: number;
  quantity: number;
}

interface Props {
  products: Product[];
  onCharge: (lines: ChargeLine[]) => void;
  busy?: boolean;
  chargeDisabledReason?: string;
}

const QUANTITY_ERROR = 'La cantidad debe ser un número entero de 1 o más.';

export function Basket({ products, onCharge, busy = false, chargeDisabledReason }: Props) {
  const [lines, setLines] = useState<Line[]>([]);
  const [error, setError] = useState<string | null>(null);

  const total = lines.reduce((sum, l) => sum + l.unitPriceCentavos * l.quantity, 0);

  function add(product: Product) {
    setError(null);
    setLines((current) => {
      const existing = current.find((l) => l.productId === product.id);
      if (existing) {
        return current.map((l) => (l === existing ? { ...l, quantity: l.quantity + 1 } : l));
      }
      return [...current, { productId: product.id, name: product.name, unitPriceCentavos: product.price_centavos, quantity: 1 }];
    });
  }

  function setQuantity(productId: string, raw: string) {
    const value = Number(raw);
    if (raw.trim() === '' || !Number.isInteger(value) || value < 1) {
      setError(QUANTITY_ERROR);
      return;
    }
    setError(null);
    setLines((current) => current.map((l) => (l.productId === productId ? { ...l, quantity: value } : l)));
  }

  function remove(productId: string) {
    setError(null);
    setLines((current) => current.filter((l) => l.productId !== productId));
  }

  const canCharge = lines.length > 0 && total > 0 && !busy && chargeDisabledReason === undefined;

  return (
    <section aria-label="Ticket">
      <div className="products">
        {products.map((p) => (
          <button key={p.id} type="button" aria-label={`Agregar ${p.name}`} onClick={() => add(p)}>
            <span>{p.name}</span>
            <strong>{p.price_display}</strong>
          </button>
        ))}
      </div>

      <ul className="lines">
        {lines.map((l) => (
          <li key={l.productId} aria-label={l.name}>
            <span>{l.name}</span>
            <input
              type="number"
              min={1}
              step={1}
              inputMode="numeric"
              aria-label={`Cantidad ${l.name}`}
              value={l.quantity}
              onChange={(e) => setQuantity(l.productId, e.target.value)}
            />
            <span>{formatCentavos(l.unitPriceCentavos * l.quantity)}</span>
            <button type="button" aria-label={`Quitar ${l.name}`} onClick={() => remove(l.productId)}>
              ✕
            </button>
          </li>
        ))}
      </ul>

      {error && <p role="alert">{error}</p>}
      <p className="total">
        Total: <strong>{formatCentavos(total)}</strong>
      </p>
      {chargeDisabledReason && lines.length > 0 && <p>{chargeDisabledReason}</p>}
      <button
        type="button"
        className="charge"
        disabled={!canCharge}
        onClick={() => onCharge(lines.map((l) => ({ product_id: l.productId, quantity: l.quantity })))}
      >
        {busy ? 'Creando cobro…' : 'Cobrar'}
      </button>
    </section>
  );
}
