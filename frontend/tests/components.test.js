import { describe, it, expect, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import DateTimeField from '../src/components/ui/DateTimeField.vue';
import FormField from '../src/components/ui/FormField.vue';
import SwitchToggle from '../src/components/ui/SwitchToggle.vue';
import RangeSlider from '../src/components/ui/RangeSlider.vue';
import BaseButton from '../src/components/ui/BaseButton.vue';

describe('DateTimeField', () => {
  const props = { name: 'abfahrt', label: 'Abfahrtszeit (ca.)', min: '2026-08-14T12:00', max: '2026-08-15T20:00' };

  it('zeigt leer nur den Platzhalter, nie "tt.mm.jjjj"', () => {
    const wrapper = mount(DateTimeField, { props: { ...props, modelValue: '' } });
    expect(wrapper.text()).toContain('Abfahrtszeit (ca.)');
    expect(wrapper.text()).not.toMatch(/tt\.mm|jjjj/i);
    expect(wrapper.find('label').classes()).toContain('opacity-0');
  });

  it('zeigt einen gewählten Wert lesbar an und blendet den Reiter ein', () => {
    const wrapper = mount(DateTimeField, { props: { ...props, modelValue: '2026-08-14T15:30' } });
    expect(wrapper.text()).toContain('14.08.2026, 15:30 Uhr');
    expect(wrapper.find('label').classes()).toContain('opacity-100');
  });

  it('gibt min/max an das native Datumsfeld weiter', () => {
    const input = mount(DateTimeField, { props: { ...props, modelValue: '' } }).find('input');
    expect(input.attributes('type')).toBe('datetime-local');
    expect(input.attributes('min')).toBe('2026-08-14T12:00');
    expect(input.attributes('max')).toBe('2026-08-15T20:00');
  });

  it('sperrt Eintippen, erlaubt aber Tab', async () => {
    const input = mount(DateTimeField, { props: { ...props, modelValue: '' } }).find('input');

    const digit = new KeyboardEvent('keydown', { key: '1', cancelable: true });
    input.element.dispatchEvent(digit);
    expect(digit.defaultPrevented).toBe(true);

    const tab = new KeyboardEvent('keydown', { key: 'Tab', cancelable: true });
    input.element.dispatchEvent(tab);
    expect(tab.defaultPrevented).toBe(false);
  });

  it('öffnet beim Klick die native Auswahl (showPicker)', async () => {
    const wrapper = mount(DateTimeField, { props: { ...props, modelValue: '' } });
    const input = wrapper.find('input');
    input.element.showPicker = vi.fn();

    await input.trigger('click');
    expect(input.element.showPicker).toHaveBeenCalledOnce();

    await input.trigger('keydown', { key: 'Enter' });
    expect(input.element.showPicker).toHaveBeenCalledTimes(2);
  });

  it('meldet den gewählten Wert per v-model', async () => {
    const wrapper = mount(DateTimeField, { props: { ...props, modelValue: '' } });
    await wrapper.find('input').setValue('2026-08-14T16:45');
    expect(wrapper.emitted('update:modelValue').at(-1)).toEqual(['2026-08-14T16:45']);
  });

  it('zeigt Fehlermeldungen unter dem Feld', () => {
    const wrapper = mount(DateTimeField, { props: { ...props, modelValue: '', error: 'Bitte wählen.' } });
    expect(wrapper.text()).toContain('Bitte wählen.');
  });
});

describe('FormField', () => {
  it('blendet den Label-Reiter erst mit einem Wert ein', async () => {
    const wrapper = mount(FormField, { props: { name: 'ort', label: 'Ort', modelValue: '' } });
    expect(wrapper.find('label').classes()).toContain('opacity-0');
    expect(wrapper.find('input').attributes('placeholder')).toBe('Ort');

    await wrapper.setProps({ modelValue: 'Graz' });
    expect(wrapper.find('label').classes()).toContain('opacity-100');
  });

  it('nutzt für mehrzeilige Felder eine Textarea', () => {
    const wrapper = mount(FormField, { props: { name: 'text', label: 'Anfragetext', multiline: true } });
    expect(wrapper.find('textarea').exists()).toBe(true);
    expect(wrapper.find('input').exists()).toBe(false);
  });

  it('meldet Eingaben per v-model und zeigt Fehler', async () => {
    const wrapper = mount(FormField, { props: { name: 'ort', label: 'Ort', error: 'Ort muss ausgefüllt werden.' } });
    await wrapper.find('input').setValue('Linz');
    expect(wrapper.emitted('update:modelValue').at(-1)).toEqual(['Linz']);
    expect(wrapper.text()).toContain('Ort muss ausgefüllt werden.');
    expect(wrapper.find('input').classes()).toContain('mfb-input-error');
  });
});

describe('SwitchToggle', () => {
  it('liefert 1/0 wie in der Datenbank und zeigt Ja/Nein', async () => {
    const wrapper = mount(SwitchToggle, { props: { label: 'Alle Plätze vergeben', modelValue: 0 } });
    expect(wrapper.text()).toContain('Nein');

    await wrapper.find('input').setValue(true);
    expect(wrapper.emitted('update:modelValue').at(-1)).toEqual([1]);

    await wrapper.setProps({ modelValue: 1 });
    expect(wrapper.text()).toContain('Ja');

    await wrapper.find('input').setValue(false);
    expect(wrapper.emitted('update:modelValue').at(-1)).toEqual([0]);
  });
});

describe('RangeSlider', () => {
  it('liefert Zahlen und zeigt den aktuellen Wert', async () => {
    const wrapper = mount(RangeSlider, { props: { name: 'seats', label: 'Plätze', modelValue: 1, min: 1, max: 10 } });
    expect(wrapper.text()).toContain('1');

    await wrapper.find('input').setValue('4');
    expect(wrapper.emitted('update:modelValue').at(-1)).toEqual([4]);
  });

  it('füllt die Spur passend zum Wert', () => {
    const style = (value) => mount(RangeSlider, { props: { name: 's', label: 'P', modelValue: value, min: 1, max: 10 } })
      .find('input').attributes('style');
    expect(style(1)).toContain('--mfb-range-fill: 0%');
    expect(style(10)).toContain('--mfb-range-fill: 100%');
  });
});

describe('BaseButton', () => {
  it('ist standardmäßig type="button" (schickt kein Formular ab)', () => {
    expect(mount(BaseButton).attributes('type')).toBe('button');
  });

  it('hat die zwei Varianten der Seite', () => {
    expect(mount(BaseButton).classes()).toContain('bg-turq-600');
    expect(mount(BaseButton, { props: { variant: 'secondary' } }).classes()).toContain('bg-turq-300');
  });
});
