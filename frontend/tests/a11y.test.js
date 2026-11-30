import { describe, it, expect, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import DateTimeField from '../src/components/ui/DateTimeField.vue';
import FormField from '../src/components/ui/FormField.vue';
import FormMessages from '../src/components/ui/FormMessages.vue';
import SwitchToggle from '../src/components/ui/SwitchToggle.vue';

const dateProps = { name: 'abfahrt', label: 'Abfahrtszeit (ca.)', modelValue: '' };

describe('Datumsfeld per Tastatur', () => {
  it('öffnet die Auswahl, wenn das Feld per Tab den Fokus bekommt', async () => {
    const input = mount(DateTimeField, { props: dateProps }).find('input');
    input.element.showPicker = vi.fn();

    await input.trigger('focus');

    expect(input.element.showPicker).toHaveBeenCalledOnce();
  });

  it('öffnet bei Klick nur einmal (nicht zusätzlich über den Fokus)', async () => {
    const input = mount(DateTimeField, { props: dateProps }).find('input');
    input.element.showPicker = vi.fn();

    await input.trigger('pointerdown');
    await input.trigger('focus');
    await input.trigger('click');

    expect(input.element.showPicker).toHaveBeenCalledOnce();
  });

  it('öffnet beim nächsten Tab-Fokus wieder (nach dem Verlassen des Felds)', async () => {
    const input = mount(DateTimeField, { props: dateProps }).find('input');
    input.element.showPicker = vi.fn();

    await input.trigger('pointerdown');
    await input.trigger('focus');
    await input.trigger('blur');
    await input.trigger('focus');

    expect(input.element.showPicker).toHaveBeenCalledOnce();
  });

  it('bricht nicht ab, wenn der Browser showPicker verweigert', async () => {
    const input = mount(DateTimeField, { props: dateProps }).find('input');
    input.element.showPicker = vi.fn(() => { throw new DOMException('nicht erlaubt', 'NotAllowedError'); });

    await expect(input.trigger('focus')).resolves.not.toThrow();
  });

  it('hat einen Namen für Screenreader (über das Label)', () => {
    const wrapper = mount(DateTimeField, { props: dateProps });
    const id = wrapper.find('input').attributes('id');
    expect(wrapper.find(`label[for="${id}"]`).text()).toBe('Abfahrtszeit (ca.)');
  });
});

describe('Fehler sind mit dem Feld verknüpft', () => {
  it('FormField: aria-invalid und aria-describedby zeigen auf die Meldung', () => {
    const wrapper = mount(FormField, { props: { name: 'ort', label: 'Ort', error: 'Ort muss ausgefüllt werden.' } });
    const input = wrapper.find('input');
    expect(input.attributes('aria-invalid')).toBe('true');
    expect(wrapper.find(`#${input.attributes('aria-describedby')}`).text()).toBe('Ort muss ausgefüllt werden.');
  });

  it('FormField: ohne Fehler keine aria-Fehlerattribute', () => {
    const input = mount(FormField, { props: { name: 'ort', label: 'Ort' } }).find('input');
    expect(input.attributes('aria-invalid')).toBeUndefined();
    expect(input.attributes('aria-describedby')).toBeUndefined();
  });

  it('DateTimeField: Fehler ebenso verknüpft', () => {
    const wrapper = mount(DateTimeField, { props: { ...dateProps, error: 'Bitte wählen.' } });
    const input = wrapper.find('input');
    expect(input.attributes('aria-invalid')).toBe('true');
    expect(wrapper.find(`#${input.attributes('aria-describedby')}`).text()).toBe('Bitte wählen.');
  });
});

describe('Meldungen und Schalter', () => {
  it('Fehlermeldungen werden sofort vorgelesen (role=alert), Erfolg als Status', () => {
    expect(mount(FormMessages, { props: { text: 'Fehler', type: 'error' } }).find('div').attributes('role')).toBe('alert');
    expect(mount(FormMessages, { props: { text: 'Danke' } }).find('div').attributes('role')).toBe('status');
  });

  it('der Ein/Aus-Schalter wird als Schalter angesagt', () => {
    expect(mount(SwitchToggle, { props: { label: 'Alle Plätze vergeben' } }).find('input').attributes('role')).toBe('switch');
  });
});
