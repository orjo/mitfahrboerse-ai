import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { postForm, toDbDateTime, toInputDateTime } from '../src/lib/api.js';
import { store } from '../src/store.js';

describe('Datumsformate', () => {
  it('wandelt das Datumsfeld-Format ins Datenbank-Format', () => {
    expect(toDbDateTime('2026-08-14T15:30')).toBe('2026-08-14 15:30');
    expect(toDbDateTime('')).toBe('');
  });

  it('wandelt Datenbank-Werte (mit oder ohne Sekunden) ins Datumsfeld-Format', () => {
    expect(toInputDateTime('2026-08-14 15:30:00')).toBe('2026-08-14T15:30');
    expect(toInputDateTime('2026-08-14 15:30')).toBe('2026-08-14T15:30');
    expect(toInputDateTime(null)).toBe('');
  });
});

describe('postForm()', () => {
  beforeEach(() => {
    store.API_URL = '/mitfahrboerse/api/';
    store.setClosed(false);
  });

  afterEach(() => {
    vi.unstubAllGlobals();
  });

  const mockFetch = (status, body) => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: status >= 200 && status < 300,
      status,
      json: () => (body === undefined ? Promise.reject(new Error('kein JSON')) : Promise.resolve(body)),
    });
    vi.stubGlobal('fetch', fetchMock);
    return fetchMock;
  };

  it('schickt formKey und Felder als FormData per POST', async () => {
    const fetchMock = mockFetch(200, { success: true });

    const res = await postForm('login', { email: 'a@example.org', code: 'abc123', leer: null });

    expect(res).toEqual({ ok: true, status: 200, data: { success: true } });
    const [url, options] = fetchMock.mock.calls[0];
    expect(url).toBe('/mitfahrboerse/api/');
    expect(options.method).toBe('POST');
    expect(options.body.get('formKey')).toBe('login');
    expect(options.body.get('email')).toBe('a@example.org');
    expect(options.body.get('leer')).toBe('');
  });

  it('zeigt bei 503 + closed die Sperrseite mit Titel und Text', async () => {
    mockFetch(503, { closed: true, title: 'Bis bald', message: 'Geschlossen.' });

    await postForm('fetchOffers');

    expect(store.closed).toBe(true);
    expect(store.closedTitle).toBe('Bis bald');
    expect(store.closedMessage).toBe('Geschlossen.');
  });

  it('liefert {} als data, wenn die Antwort kein JSON ist', async () => {
    mockFetch(500, undefined);

    const res = await postForm('login');

    expect(res).toEqual({ ok: false, status: 500, data: {} });
    expect(store.closed).toBe(false);
  });

  it('meldet fehlende Verbindung verständlich', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')));

    const res = await postForm('login');

    expect(res.ok).toBe(false);
    expect(res.status).toBe(0);
    expect(res.data.message).toMatch(/Keine Verbindung/);
  });
});
