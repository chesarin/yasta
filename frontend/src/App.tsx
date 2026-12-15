import { useEffect, useState } from 'react';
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
  return <SellPage />;
}
