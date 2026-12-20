import { ApiError, request } from '../lib/http';
import { errorText } from '../lib/errors';

function mockFetch(status: number, body?: unknown) {
  // Новый Response на каждый вызов: тело ответа можно прочитать только один раз.
  const fn = vi.fn().mockImplementation(async () => new Response(body === undefined ? null : JSON.stringify(body), { status }));
  vi.stubGlobal('fetch', fn);
  return fn;
}

const signIn = () =>
  sessionStorage.setItem('pfk.session', JSON.stringify({ token: 'test-token', expiresAt: new Date(Date.now() + 60_000).toISOString(), user: { id: 'u1', login: 'u1', role: 'admin' } }));

afterEach(() => { vi.unstubAllGlobals(); sessionStorage.clear(); });

describe('request', () => {
  it('отправляет токен и тело', async () => {
    signIn();
    const fetchMock = mockFetch(201, { id: 'b1' });
    await request('/sales-api', '/api/v1/bookings', {
      method: 'POST',
      body: { sessionId: 's1', seats: [{ row: 1, number: 2 }] },
    });
    const [url, init] = fetchMock.mock.calls[0];
    expect(url).toBe('/sales-api/api/v1/bookings');
    expect(init.headers.Authorization).toBe('Bearer test-token');
    expect(JSON.parse(init.body)).toEqual({ sessionId: 's1', seats: [{ row: 1, number: 2 }] });
  });

  it('отправляет токен в каждый сервис, а без входа не отправляет', async () => {
    signIn();
    const fetchMock = mockFetch(201, { id: 'h1' });
    await request('/scheduling-api', '/api/v1/halls', { method: 'POST', body: { name: 'Зал', rows: [8] } });
    expect(fetchMock.mock.calls[0][1].headers.Authorization).toBe('Bearer test-token');

    sessionStorage.clear();
    await request('/catalog-api', '/api/v1/films');
    expect(fetchMock.mock.calls[1][1].headers.Authorization).toBeUndefined();
  });

  it('забывает вход, если сервис не принял токен', async () => {
    signIn();
    const dropped = vi.fn();
    window.addEventListener('pfk:session-dropped', dropped);
    mockFetch(401, { error: 'UNAUTHORIZED', message: 'Authentication required' });

    await expect(request('/catalog-api', '/api/v1/genres', { method: 'POST', body: { name: 'Драма' } })).rejects.toBeInstanceOf(ApiError);
    expect(sessionStorage.getItem('pfk.session')).toBeNull();
    expect(dropped).toHaveBeenCalledOnce();
    window.removeEventListener('pfk:session-dropped', dropped);
  });

  it('не трогает вход при других ошибках 401, например неверном пароле', async () => {
    signIn();
    mockFetch(401, { error: 'INVALID_CREDENTIALS', message: 'Invalid login or password' });
    const error = await request('/auth-api', '/api/v1/auth/login', { method: 'POST', body: {} }).catch((e: unknown) => e);
    expect(errorText(error)).toBe('Неверный логин или пароль.');
    expect(sessionStorage.getItem('pfk.session')).not.toBeNull();
  });

  it('добавляет query и пропускает пустые значения', async () => {
    const fetchMock = mockFetch(200, { items: [] });
    await request('/catalog-api', '/api/v1/films', { query: { status: 'in_rotation', genreId: undefined } });
    expect(fetchMock.mock.calls[0][0]).toBe('/catalog-api/api/v1/films?status=in_rotation');
  });

  it('возвращает undefined на 204', async () => {
    mockFetch(204);
    await expect(request('/catalog-api', '/api/v1/genres/1', { method: 'DELETE' })).resolves.toBeUndefined();
  });

  it('превращает ошибку бэкенда в ApiError с кодом', async () => {
    mockFetch(409, { error: 'SEAT_ALREADY_TAKEN', message: 'Seat is already taken' });
    const error = await request('/sales-api', '/api/v1/sales').catch((e: unknown) => e);
    expect(error).toBeInstanceOf(ApiError);
    expect((error as ApiError).code).toBe('SEAT_ALREADY_TAKEN');
    expect((error as ApiError).status).toBe(409);
    expect(errorText(error)).toMatch(/уже занято/);
  });

  it('сообщает о сетевом сбое', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('failed')));
    const error = await request('/sales-api', '/x').catch((e: unknown) => e);
    expect((error as ApiError).code).toBe('NETWORK_ERROR');
  });

  it('не падает, если сервер вернул не JSON', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response('Bad Gateway', { status: 502 })));
    const error = await request('/sales-api', '/x').catch((e: unknown) => e);
    expect((error as ApiError).code).toBe('HTTP_502');
  });
});
