import { store } from '../store.js';

// Schickt ein Formular an die PHP-API (immer POST mit FormData, wie es backend/index.php erwartet).
// Gibt { ok, status, data } zurück. data ist das JSON der Antwort, oder {} wenn keines kam.
export const postForm = async (formKey, fields = {}) => {
  const formData = new FormData();
  formData.append('formKey', formKey);

  for (const [key, value] of Object.entries(fields)) {
    formData.append(key, value === null || value === undefined ? '' : value);
  }

  try {
    const response = await fetch(store.API_URL, { method: 'POST', body: formData });
    const data = await response.json().catch(() => ({}));

    if (response.status === 503 && data.closed) {
      store.setClosed(true, data.title || '', data.message || '');
    }

    return { ok: response.ok, status: response.status, data };
  } catch (e) {
    return { ok: false, status: 0, data: { message: 'Keine Verbindung zum Server. Bitte später noch einmal probieren.' } };
  }
};

// Datum aus dem Eingabefeld (JJJJ-MM-TTTHH:MM) ins Format der Datenbank (JJJJ-MM-TT HH:MM) und zurück
export const toDbDateTime = (value) => (value ? value.replace('T', ' ') : '');
export const toInputDateTime = (value) => (value ? value.slice(0, 16).replace(' ', 'T') : '');
