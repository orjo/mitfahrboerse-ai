<template>
  <!-- Oben immer Platz für den Label-Reiter, damit nichts springt, wenn er beim Tippen erscheint -->
  <div class="mfb-field">
    <div class="relative">
      <!-- Label-Reiter links oben am Feld, sichtbar sobald etwas eingetragen ist (Platzhalter verschwindet dann) -->
      <label :for="id" class="mfb-label-tab" :class="[hasValue ? 'opacity-100' : 'opacity-0', error ? 'text-redfont-50' : 'text-white']">
        {{ label }}
      </label>

      <textarea v-if="multiline" :id="id" :name="name" :value="modelValue" :placeholder="label" rows="3"
        :aria-invalid="error ? 'true' : undefined" :aria-describedby="error ? errorId : undefined"
        class="mfb-input min-h-[5.5rem]" :class="{ 'mfb-input-error': error }"
        @input="$emit('update:modelValue', $event.target.value)"></textarea>

      <input v-else :id="id" :name="name" :type="type" :value="modelValue" :placeholder="label"
        :min="min" :max="max" :autocomplete="autocomplete"
        :aria-invalid="error ? 'true' : undefined" :aria-describedby="error ? errorId : undefined"
        class="mfb-input" :class="{ 'mfb-input-error': error }"
        @input="$emit('update:modelValue', $event.target.value)" />
    </div>

    <div v-if="error" :id="errorId" class="mt-1 text-sm text-redfont-50">{{ error }}</div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: { type: [String, Number], default: '' },
  name: { type: String, required: true },
  label: { type: String, required: true },
  type: { type: String, default: 'text' },
  multiline: { type: Boolean, default: false },
  error: { type: String, default: '' },
  min: { type: String, default: undefined },
  max: { type: String, default: undefined },
  autocomplete: { type: String, default: undefined },
});

defineEmits(['update:modelValue']);

// eindeutige id pro Feld, damit das Label zum Feld gehört
const id = `mfb-${props.name}-${Math.random().toString(36).slice(2, 8)}`;
const errorId = `${id}-error`;

// Reiter zeigen, sobald etwas eingetragen ist (Datum/Uhrzeit: eigene Komponente DateTimeField)
const hasValue = computed(() => props.modelValue !== null && props.modelValue !== undefined && String(props.modelValue) !== '');
</script>
