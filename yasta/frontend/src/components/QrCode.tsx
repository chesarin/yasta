import QRCode from 'qrcode';
import { useEffect, useState } from 'react';

/** Encodes the CoDi payload in the browser. The provider never sends an image. */
export function QrCode({ value }: { value: string }) {
  const [src, setSrc] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    QRCode.toString(value, { type: 'svg', margin: 2, width: 280, errorCorrectionLevel: 'M' })
      .then((svg) => {
        if (!cancelled) setSrc(`data:image/svg+xml;utf8,${encodeURIComponent(svg)}`);
      })
      .catch(() => {
        if (!cancelled) setSrc(null);
      });
    return () => {
      cancelled = true;
    };
  }, [value]);

  if (!src) return <p>Preparando código…</p>;
  return <img src={src} width={280} height={280} alt="Código QR de CoDi para pagar" />;
}
