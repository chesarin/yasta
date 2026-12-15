import type { DaySnapshot } from '../api/client';
import { formatCentavos } from '../money';

function cobros(n: number): string {
  return n === 1 ? '1 cobro' : `${n} cobros`;
}

export function CloseSummary({ day }: { day: DaySnapshot }) {
  return (
    <section aria-label="Resumen del día">
      <dl className="figures">
        <div>
          <dt>Cobrado ({cobros(day.collected_count)})</dt>
          <dd>{day.collected_display}</dd>
        </div>
        <div>
          <dt>Sin pagar ({cobros(day.missing_count)})</dt>
          <dd>{day.missing_display}</dd>
        </div>
      </dl>
      {!day.balanced && <p>Las cifras no cuadran. Avisa a quien administra el sistema antes de cerrar.</p>}

      {day.cashiers.length > 0 && (
        <table>
          <caption>Por cajero</caption>
          <thead>
            <tr>
              <th scope="col">Cajero</th>
              <th scope="col">Cobrado</th>
              <th scope="col">Sin pagar</th>
            </tr>
          </thead>
          <tbody>
            {day.cashiers.map((c) => (
              <tr key={c.cashier_name}>
                <th scope="row">{c.cashier_name}</th>
                <td>{`${cobros(c.collected_count)} · ${formatCentavos(c.collected_centavos)}`}</td>
                <td>{`${cobros(c.missing_count)} · ${formatCentavos(c.missing_centavos)}`}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}

      {day.exceptions.length > 0 && (
        <>
          <h2>Pagos sin aplicar</h2>
          <p>Estos pagos llegaron pero no se suman a lo cobrado ni a lo que falta.</p>
          <ul>
            {day.exceptions.map((e, i) => (
              <li key={`${e.num_ref ?? 'x'}-${i}`}>{e.message}</li>
            ))}
          </ul>
        </>
      )}
    </section>
  );
}
