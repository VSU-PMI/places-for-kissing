import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { AuthProvider } from '../auth/AuthContext';
import { SessionPage } from '../pages/SessionPage';

const SESSION = '01900000-0000-7000-8000-000000000001';
const tomorrow = new Date(Date.now() + 86_400_000).toISOString();

const seatsResponse = {
  sessionId: SESSION,
  startsAt: tomorrow,
  price: 45000,
  items: [
    { row: 1, number: 1, status: 'free' },
    { row: 1, number: 2, status: 'free' },
    { row: 1, number: 3, status: 'sold' },
  ],
};

const json = (status: number, body: unknown) => new Response(JSON.stringify(body), { status });

function renderPage(role: 'viewer' | 'cashier') {
  sessionStorage.setItem('pfk.session', JSON.stringify({ token: 'test-token', expiresAt: tomorrow, user: { id: 'u1', role } }));
  return render(
    <AuthProvider>
      <MemoryRouter initialEntries={[`/sessions/${SESSION}`]}>
        <Routes>
          <Route path="/sessions/:sessionId" element={<SessionPage />} />
          <Route path="/bookings/:bookingId" element={<p>Страница брони</p>} />
        </Routes>
      </MemoryRouter>
    </AuthProvider>,
  );
}

beforeEach(() => localStorage.clear());
afterEach(() => vi.unstubAllGlobals());

describe('выбор мест на сеанс', () => {
  it('зритель бронирует выбранные места и переходит на страницу брони', async () => {
    const fetchMock = vi.fn(async (url: string, init?: RequestInit) => {
      if (url.includes('/seats')) return json(200, seatsResponse);
      if (url.endsWith('/api/v1/bookings') && init?.method === 'POST') return json(201, { id: 'booking-1' });
      return json(404, { error: 'SESSION_NOT_FOUND', message: 'nope' }); // расписание недоступно: экран должен работать
    });
    vi.stubGlobal('fetch', fetchMock);
    renderPage('viewer');

    await userEvent.click(await screen.findByRole('button', { name: /Ряд 1, место 1, свободно/ }));
    await userEvent.click(screen.getByRole('button', { name: /Ряд 1, место 2, свободно/ }));
    expect(screen.getByText(/900\s₽/)).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Забронировать' }));
    expect(await screen.findByText('Страница брони')).toBeInTheDocument();

    const post = fetchMock.mock.calls.find(([, init]) => init?.method === 'POST')!;
    const init = post[1] as RequestInit & { headers: Record<string, string> };
    expect(post[0]).toBe('/sales-api/api/v1/bookings');
    expect(init.headers.Authorization).toBe('Bearer test-token');
    expect(JSON.parse(init.body as string)).toEqual({
      sessionId: SESSION,
      seats: [
        { row: 1, number: 1 },
        { row: 1, number: 2 },
      ],
    });
  });

  it('кассир продаёт через /sales, а не через бронь', async () => {
    const fetchMock = vi.fn(async (url: string, init?: RequestInit) => {
      if (url.includes('/seats')) return json(200, seatsResponse);
      if (url.endsWith('/api/v1/sales') && init?.method === 'POST') return json(201, { id: 'booking-2' });
      return json(404, { error: 'SESSION_NOT_FOUND', message: 'nope' });
    });
    vi.stubGlobal('fetch', fetchMock);
    renderPage('cashier');

    await userEvent.click(await screen.findByRole('button', { name: /Ряд 1, место 1, свободно/ }));
    await userEvent.click(screen.getByRole('button', { name: 'Продать билеты' }));
    expect(await screen.findByText('Страница брони')).toBeInTheDocument();
    expect(fetchMock.mock.calls.some(([url]) => String(url).endsWith('/api/v1/sales'))).toBe(true);
  });

  it('при конфликте мест показывает понятную ошибку и обновляет схему', async () => {
    let seatCalls = 0;
    vi.stubGlobal(
      'fetch',
      vi.fn(async (url: string, init?: RequestInit) => {
        if (url.includes('/seats')) {
          seatCalls += 1;
          return json(200, seatsResponse);
        }
        if (init?.method === 'POST') return json(409, { error: 'SEAT_ALREADY_TAKEN', message: 'Seat is already taken' });
        return json(404, { error: 'SESSION_NOT_FOUND', message: 'nope' });
      }),
    );
    renderPage('viewer');

    await userEvent.click(await screen.findByRole('button', { name: /Ряд 1, место 1, свободно/ }));
    await userEvent.click(screen.getByRole('button', { name: 'Забронировать' }));

    expect(await screen.findByRole('alert')).toHaveTextContent(/уже занято/);
    await waitFor(() => expect(seatCalls).toBeGreaterThan(1));
    expect(screen.getByRole('button', { name: 'Забронировать' })).toBeDisabled(); // выбор сброшен
  });
});
