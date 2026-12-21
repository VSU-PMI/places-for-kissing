import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { Sessions } from '../pages/admin/Sessions';

const film = { id: 'f1', title: 'Амели', durationMinutes: 105, status: 'in_rotation', description: '', ageRating: '12+', genres: [], directors: [], actors: [] };
const hall = { id: 'h1', name: 'Красный', status: 'active', rows: [5] };
const session = { id: 's1', filmId: 'f1', hallId: 'h1', startsAt: '2090-01-01T15:00:00Z', price: 45050 };
const past = { ...session, id: 's0', startsAt: '2020-01-01T15:00:00Z' };

const json = (status: number, body: unknown) => new Response(body === undefined ? null : JSON.stringify(body), { status });

/** Списки отдаются всегда, на изменение сеанса отвечает change. */
function renderPage(change: () => Response) {
  const fetchMock = vi.fn(async (url: string, init?: RequestInit) => {
    if (init?.method && init.method !== 'GET') return change();
    if (url.includes('/films')) return json(200, { items: [film] });
    if (url.includes('/halls')) return json(200, { items: [hall] });
    return json(200, { items: [past, session] });
  });
  vi.stubGlobal('fetch', fetchMock);
  vi.stubGlobal('scrollTo', vi.fn());
  vi.stubGlobal('confirm', vi.fn(() => true));
  render(<Sessions />);
  return () => fetchMock.mock.calls.filter(([, init]) => init?.method && init.method !== 'GET');
}

const row = async () => (await screen.findAllByRole('listitem'))[1];

afterEach(() => vi.unstubAllGlobals());

describe('Сеансы администратора', () => {
  it('меняет сеанс, не считая его пересечением с самим собой', async () => {
    const changes = renderPage(() => json(200, session));

    await userEvent.click(within(await row()).getByRole('button', { name: 'Изменить' }));
    await userEvent.click(screen.getByRole('button', { name: 'Сохранить' }));

    expect(await screen.findByText('Сеанс изменён.')).toBeInTheDocument();
    const [[url, init]] = changes();
    expect([init?.method, url]).toEqual(['PUT', '/scheduling-api/api/v1/sessions/s1']);
    expect(JSON.parse(String(init?.body))).toEqual({ filmId: 'f1', hallId: 'h1', startsAt: '2090-01-01T15:00:00.000Z', price: 45050 });
  });

  it('отменяет сеанс после подтверждения', async () => {
    const changes = renderPage(() => json(204, undefined));

    vi.mocked(window.confirm).mockReturnValueOnce(false);
    await userEvent.click(within(await row()).getByRole('button', { name: 'Отменить' }));
    expect(changes()).toHaveLength(0);

    await userEvent.click(within(await row()).getByRole('button', { name: 'Отменить' }));
    expect(await screen.findByText('Сеанс отменён.')).toBeInTheDocument();
    expect(changes().map(([url, init]) => [init?.method, url])).toEqual([['DELETE', '/scheduling-api/api/v1/sessions/s1']]);
  });

  it('объясняет, почему сеанс с билетами отменить нельзя', async () => {
    renderPage(() => json(409, { error: 'SESSION_HAS_BOOKINGS', message: 'Session has active bookings or sold tickets' }));

    await userEvent.click(within(await row()).getByRole('button', { name: 'Отменить' }));

    expect(await screen.findByRole('alert')).toHaveTextContent('На сеанс есть брони или билеты');
  });

  it('не предлагает менять прошедший сеанс', async () => {
    renderPage(() => json(200, session));

    const [first] = await screen.findAllByRole('listitem');
    expect(within(first).queryByRole('button')).toBeNull();
  });
});
