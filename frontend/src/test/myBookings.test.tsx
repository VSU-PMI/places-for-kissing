import { render, screen } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { AuthProvider } from '../auth/AuthContext';
import { MyBookings } from '../pages/MyBookings';

const tomorrow = new Date(Date.now() + 86_400_000).toISOString();

const booking = {
  id: 'booking-1',
  code: 'K7M2QX',
  sessionId: '01900000-0000-7000-8000-000000000001',
  status: 'paid',
  expiresAt: null,
  totalPrice: 90000,
  tickets: [
    { id: 't1', row: 1, number: 1, price: 45000 },
    { id: 't2', row: 1, number: 2, price: 45000 },
  ],
  createdAt: '2026-12-20T18:00:00Z',
};

const json = (status: number, body: unknown) => new Response(JSON.stringify(body), { status });

function renderPage(fetchMock: ReturnType<typeof vi.fn>) {
  vi.stubGlobal('fetch', fetchMock);
  sessionStorage.setItem('pfk.session', JSON.stringify({ token: 'test-token', expiresAt: tomorrow, user: { id: 'u1', login: 'viewer', role: 'viewer' } }));
  return render(
    <AuthProvider>
      <MemoryRouter>
        <MyBookings />
      </MemoryRouter>
    </AuthProvider>,
  );
}

afterEach(() => {
  vi.unstubAllGlobals();
  sessionStorage.clear();
});

describe('Мои брони', () => {
  it('берёт список с сервера sales по токену', async () => {
    const fetchMock = vi.fn(async () => json(200, { items: [booking] }));
    renderPage(fetchMock);

    expect(await screen.findByText('K7M2QX')).toBeInTheDocument();
    expect(screen.getByText(/2 места/)).toBeInTheDocument();
    const [url, init] = fetchMock.mock.calls[0] as unknown as [string, RequestInit & { headers: Record<string, string> }];
    expect(url).toBe('/sales-api/api/v1/bookings');
    expect(init.headers.Authorization).toBe('Bearer test-token');
  });

  it('показывает пустое состояние, если броней нет', async () => {
    renderPage(vi.fn(async () => json(200, { items: [] })));

    expect(await screen.findByText('Броней пока нет')).toBeInTheDocument();
  });

  it('показывает ошибку, если sales не отвечает', async () => {
    renderPage(vi.fn().mockRejectedValue(new TypeError('Failed to fetch')));

    expect(await screen.findByRole('alert')).toHaveTextContent(/Нет связи с сервером/);
  });
});
