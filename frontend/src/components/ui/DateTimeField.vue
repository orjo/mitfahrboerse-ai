<template>
  <!--
    Datum + Uhrzeit: Das sichtbare Feld ist nur Anzeige ("14.08.2026, 15:30 Uhr" bzw. der Platzhalter).
    Gewählt wird ausschließlich über die native Auswahl des Browsers (Kalender/Uhr-Modal).
    Darüber liegt unsichtbar ein <input type="datetime-local">: Klick/Tippen öffnet dessen Auswahl,
    direktes Eintippen ist gesperrt. So erscheint auch nie "tt.mm.jjjj, --:--".
  -->
  <div class="mfb-field">
    <div class="relative">
      <label :for="id" class="mfb-label-tab text-white" :class="[modelValue ? 'opacity-100' : 'opacity-0', error ? '!text-redfont-50' : '']">
        {{ label }}
      </label>

      <!-- Das unsichtbare native Feld steht vor der Anzeige, damit diese per "peer" den Tastaturfokus sichtbar machen kann -->
      <input ref="input" :id="id" :name="name" type="datetime-local" :value="modelValue" :min="min" :max="max"
        :aria-invalid="error ? 'true' : undefined" :aria-describedby="error ? errorId : undefined"
        class="peer absolute inset-0 z-10 w-full h-full opacity-0 cursor-pointer"
        @pointerdown="openedByPointer = true" @focus="onFocus" @blur="openedByPointer = false"
        @click="openPicker" @keydown="onKeydown"
        @input="$emit('update:modelValue', $event.target.value)"
        @change="$emit('update:modelValue', $event.target.value)" />

      <div class="mfb-input !flex items-center justify-between gap-2
        peer-focus-visible:border-turq-300 peer-focus-visible:ring-2 peer-focus-visible:ring-turq-300/40"
        :class="{ 'mfb-input-error': error }" aria-hidden="true">
        <span :class="modelValue ? '' : 'text-gray-500'">{{ modelValue ? formatted : label }}</span>
        <!-- Kalender-Symbol -->
        <svg class="w-5 h-5 shrink-0 text-turq-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2" />
          <path d="M16 2v4M8 2v4M3 10h18" />
        </svg>
      </div>
    </div>

    <div v-if="error" :id="errorId" class="mt-1 text-sm text-redfont-50">{{ error }}</div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  // Wert im Format JJJJ-MM-TTTHH:MM (leer = noch nichts gewählt)
  modelValue: { type: String, default: '' },
  name: { type: String, required: true },
  label: { type: String, required: true },
  error: { type: String, default: '' },
  min: { type: String, default: undefined },
  max: { type: String, default: undefined },
});

defineEmits(['update:modelValue']);

const input = ref(null);
const id = `mfb-${props.name}-${Math.random().toString(36).slice(2, 8)}`;
const errorId = `${id}-error`;

// Fokus per Maus/Finger öffnet die Auswahl schon über den Klick; nur Tastatur-Fokus (Tab) öffnet sie hier
const openedByPointer = ref(false);

const onFocus = () => {
  if (!openedByPointer.value) {
    openPicker();
  }
};

// Anzeige z.B. "14.08.2026, 15:30 Uhr"
const formatted = computed(() => {
  if (!props.modelValue) {
    return '';
  }

  const [date, time] = props.modelValue.split('T');
  const [y, m, d] = date.split('-');

  return `${d}.${m}.${y}, ${time.slice(0, 5)} Uhr`;
});

const openPicker = () => {
  // showPicker gibt es in allen aktuellen Browsern; ältere öffnen die Auswahl beim Tippen selbst
  try {
    input.value?.showPicker?.();
  } catch (e) {
    // z.B. wenn der Browser es ohne direkte Nutzeraktion ablehnt: dann bleibt der normale Klick
  }
};

// Kein Eintippen: nur Tab (weiterspringen) ist erlaubt, Enter/Leertaste öffnen die Auswahl
const onKeydown = (event) => {
  if (event.key === 'Tab') {
    return;
  }

  event.preventDefault();

  if (event.key === 'Enter' || event.key === ' ') {
    openPicker();
  }
};
</script>
