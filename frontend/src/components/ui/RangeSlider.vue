<template>
  <!-- Schieberegler mit Zahl daneben: Kreis hell-türkis, gewählter Teil der Spur dunkeltürkis -->
  <label class="flex items-center gap-4">
    <span class="text-redfont-100 w-16 shrink-0">{{ label }}</span>
    <input type="range" :name="name" :min="min" :max="max" step="1" :value="modelValue"
      class="mfb-range w-full cursor-pointer" :style="{ '--mfb-range-fill': fillPercent + '%' }"
      @input="$emit('update:modelValue', Number($event.target.value))" />
    <span class="shrink-0 min-w-[2rem] text-center px-2 py-0.5 rounded bg-turq-300 text-white text-sm">{{ modelValue }}</span>
  </label>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: { type: Number, default: 1 },
  name: { type: String, required: true },
  label: { type: String, required: true },
  min: { type: Number, default: 1 },
  max: { type: Number, default: 10 },
});

defineEmits(['update:modelValue']);

// Anteil der Spur links vom Kreis (für die dunkle Füllung)
const fillPercent = computed(() => {
  const span = props.max - props.min;
  return span > 0 ? ((props.modelValue - props.min) / span) * 100 : 0;
});
</script>
