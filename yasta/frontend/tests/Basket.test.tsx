import { fireEvent, render, screen, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { Basket } from '../src/components/Basket';
import type { Product } from '../src/api/client';

const americano: Product = { id: 'p1', name: 'Americano', price_centavos: 4500, price_display: '$45.00' };
const pan: Product = { id: 'p2', name: 'Pan dulce', price_centavos: 2500, price_display: '$25.00' };

function add(name: string) {
  fireEvent.click(screen.getByRole('button', { name: new RegExp(`agregar ${name}`, 'i') }));
}

describe('Basket', () => {
  it('cannot charge an empty basket', () => {
    const onCharge = vi.fn();
    render(<Basket products={[americano, pan]} onCharge={onCharge} />);
    const charge = screen.getByRole('button', { name: /cobrar/i });
    expect(charge).toBeDisabled();
    fireEvent.click(charge);
    expect(onCharge).not.toHaveBeenCalled();
  });

  it('adding the same product again increases its quantity on one line', () => {
    render(<Basket products={[americano, pan]} onCharge={vi.fn()} />);
    add('Americano');
    add('Americano');
    add('Pan dulce');

    expect(screen.getAllByRole('listitem')).toHaveLength(2);
    const line = screen.getByRole('listitem', { name: /americano/i });
    expect(within(line).getByLabelText(/cantidad/i)).toHaveValue(2);
    expect(screen.getByText(/total/i)).toHaveTextContent('$115.00');
  });

  it('sends the lines to charge with product ids and quantities only', () => {
    const onCharge = vi.fn();
    render(<Basket products={[americano, pan]} onCharge={onCharge} />);
    add('Americano');
    add('Americano');
    fireEvent.click(screen.getByRole('button', { name: /cobrar/i }));
    expect(onCharge).toHaveBeenCalledWith([{ product_id: 'p1', quantity: 2 }]);
  });

  it.each(['0', '-1', '1.5', ''])('rejects quantity %j and keeps the previous one', (bad) => {
    render(<Basket products={[americano]} onCharge={vi.fn()} />);
    add('Americano');
    const input = screen.getByLabelText(/cantidad/i);
    fireEvent.change(input, { target: { value: bad } });

    expect(screen.getByRole('alert')).toHaveTextContent(/número entero de 1 o más/i);
    expect(screen.getByLabelText(/cantidad/i)).toHaveValue(1);
    expect(screen.getByText(/total/i)).toHaveTextContent('$45.00');
  });

  it('accepts a whole quantity typed by hand', () => {
    render(<Basket products={[americano]} onCharge={vi.fn()} />);
    add('Americano');
    fireEvent.change(screen.getByLabelText(/cantidad/i), { target: { value: '3' } });
    expect(screen.queryByRole('alert')).toBeNull();
    expect(screen.getByText(/total/i)).toHaveTextContent('$135.00');
  });

  it('keeps the price a line had when it was added, even if the catalog changes', () => {
    const { rerender } = render(<Basket products={[americano]} onCharge={vi.fn()} />);
    add('Americano');
    rerender(<Basket products={[{ ...americano, price_centavos: 9900, price_display: '$99.00' }]} onCharge={vi.fn()} />);
    expect(screen.getByText(/total/i)).toHaveTextContent('$45.00');
  });

  it('removes a line', () => {
    render(<Basket products={[americano]} onCharge={vi.fn()} />);
    add('Americano');
    fireEvent.click(screen.getByRole('button', { name: /quitar americano/i }));
    expect(screen.queryAllByRole('listitem')).toHaveLength(0);
    expect(screen.getByRole('button', { name: /cobrar/i })).toBeDisabled();
  });
});
