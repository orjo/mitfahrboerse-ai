import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import TableOfferEntry from '../src/components/TableOfferEntry.vue';

const row = (overrides = {}) => ({
  id: '7',
  type: 'offer',
  name: 'Lorenz',
  location: 'Graz',
  seats: '3',
  completed: 0,
  remarks: 'Platz für Gepäck',
  departure_time_towards: '2026-08-14 12:00',
  departure_time_return: '2026-08-16 20:00',
  ...overrides,
});

// TableOfferEntry rendert mehrere <tr>; für den Test in eine Tabelle einbetten
const mountEntry = (r) => mount({
  components: { TableOfferEntry },
  template: '<table><tbody><TableOfferEntry :row="row" :ownEntries="[]" /></tbody></table>',
  data: () => ({ row: r }),
});

describe('TableOfferEntry', () => {
  it('aktiver Eintrag: kein Schild, helle Zeilen, nichts durchgestrichen', () => {
    const w = mountEntry(row());
    expect(w.text()).not.toContain('Alle Plätze vergeben');
    expect(w.find('tr.bg-turq-300').exists()).toBe(true);
    expect(w.find('td.line-through').exists()).toBe(false);
  });

  it('inaktives Angebot: Schild "Alle Plätze vergeben", dunkle Zeilen, Werte durchgestrichen', () => {
    const w = mountEntry(row({ completed: 1 }));
    expect(w.text()).toContain('Alle Plätze vergeben');
    expect(w.find('tr.bg-turq-300').exists()).toBe(false);
    expect(w.findAll('td.line-through')).toHaveLength(4);
  });

  it('inaktive Suche: Schild "Suchanfrage inaktiv"', () => {
    expect(mountEntry(row({ completed: 1, type: 'search' })).text()).toContain('Suchanfrage inaktiv');
  });

  it('nutzt keine Transparenz mehr (drückte den Kontrast unter 3:1)', () => {
    for (const completed of [0, 1]) {
      expect(mountEntry(row({ completed })).html()).not.toMatch(/opacity-(50|75|80)/);
    }
  });
});
