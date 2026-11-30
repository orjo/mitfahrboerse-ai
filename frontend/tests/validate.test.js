import { describe, it, expect } from 'vitest';
import { validate, hasErrors } from '../src/lib/validate.js';

describe('validate()', () => {
  it('meldet leere Pflichtfelder (auch nur Leerzeichen)', () => {
    const errors = validate({ email: '   ' }, { email: { label: 'E-Mail', required: true } });
    expect(errors.email).toBe('E-Mail muss ausgefüllt werden.');
  });

  it('prüft E-Mail-Adressen', () => {
    const rules = { email: { label: 'E-Mail', email: true } };
    expect(validate({ email: 'kein-at.example.org' }, rules).email).toBe('E-Mail muss eine gültige E-Mail-Adresse sein.');
    expect(validate({ email: 'a@b' }, rules).email).toBeDefined();
    expect(validate({ email: 'a@example.org' }, rules)).toEqual({});
  });

  it('prüft die höchste Zeichenzahl', () => {
    const rules = { remarks: { label: 'Sonstige Anmerkungen', maxLength: 255 } };
    expect(validate({ remarks: 'a'.repeat(255) }, rules)).toEqual({});
    expect(validate({ remarks: 'a'.repeat(256) }, rules).remarks).toBe('Sonstige Anmerkungen darf maximal 255 Zeichen haben.');
  });

  it('prüft den erlaubten Datumsbereich', () => {
    const rules = { t: { label: 'Abfahrtszeit (ca.)', required: true, min: '2026-08-14T12:00', max: '2026-08-15T20:00' } };
    expect(validate({ t: '2026-08-14T12:00' }, rules)).toEqual({});
    expect(validate({ t: '2026-08-15T20:00' }, rules)).toEqual({});
    expect(validate({ t: '2026-08-14T11:59' }, rules).t).toMatch(/muss zwischen 14\.8\. 12:00 und 15\.8\. 20:00 liegen/);
    expect(validate({ t: '2026-08-16T10:00' }, rules).t).toBeDefined();
  });

  it('lässt leere optionale Felder durch', () => {
    expect(validate({ name: '' }, { name: { label: 'Name', maxLength: 255 } })).toEqual({});
    expect(validate({}, { name: { label: 'Name', email: true } })).toEqual({});
  });

  it('meldet pro Feld nur den ersten Fehler', () => {
    const errors = validate({ email: '' }, { email: { label: 'E-Mail', required: true, email: true } });
    expect(errors.email).toBe('E-Mail muss ausgefüllt werden.');
  });

  it('hasErrors() erkennt, ob Fehler vorliegen', () => {
    expect(hasErrors({})).toBe(false);
    expect(hasErrors({ a: 'x' })).toBe(true);
  });
});
