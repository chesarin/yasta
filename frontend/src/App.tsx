import { useEffect, useState } from 'react';
import { ClosePage } from './pages/ClosePage';
import { PayPage } from './pages/PayPage';
import { SellPage } from './pages/SellPage';

function useHash(): string {
  const [hash, setHash] = useState(window.location.hash);
  useEffect(() => {
    const onChange = () => setHash(window.location.hash);
    window.addEventListener('hashchange', onChange);
    return () => window.removeEventListener('hashchange', onChange);
  }, []);
  return hash;
}

export function App() {
  const hash = useHash();
  const pay = /^#\/cobro\/([^/]+)$/.exec(hash);
  if (pay?.[1]) return <PayPage ticketId={decodeURIComponent(pay[1])} />;
  const stored = /^#\/cierre\/([^/]+)$/.exec(hash);
  if (stored?.[1]) return <ClosePage closedDayId={decodeURIComponent(stored[1])} />;
  if (hash === '#/cierre') return <ClosePage />;
  return <SellPage />;
}
