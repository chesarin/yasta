/** Integer centavos to es-MX pesos, with no floating point. */
export function formatCentavos(centavos: number): string {
  const pesos = Math.floor(centavos / 100);
  const cents = centavos % 100;
  const grouped = String(pesos).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  return `$${grouped}.${String(cents).padStart(2, '0')}`;
}
