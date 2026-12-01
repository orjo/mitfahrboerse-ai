<template>
  <!-- Ein/Aus-Schalter (ersetzt das Vueform-Toggle), Wert 1 oder 0 wie in der Datenbank -->
  <label class="inline-flex items-center gap-3 cursor-pointer select-none">
    <span class="text-redfont-100">{{ label }}</span>
    <input type="checkbox" role="switch" class="sr-only peer" :checked="modelValue === 1"
      @change="$emit('update:modelValue', $event.target.checked ? 1 : 0)" />
    <!-- Spur: aus grau, an weiß (dunkeltürkis wäre auf dem roten Kasten kaum sichtbar, 1,1:1); Kreis hell-türkis -->
    <span class="relative w-14 h-6 rounded-full bg-gray-300 transition-colors peer-checked:bg-white
      after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-turq-300
      after:transition-transform peer-checked:after:translate-x-8 peer-focus-visible:ring-2 peer-focus-visible:ring-white">
    </span>
    <span class="text-sm text-gray-300 w-8">{{ modelValue === 1 ? 'Ja' : 'Nein' }}</span>
  </label>
</template>

<script setup>
defineProps({
  modelValue: { type: Number, default: 0 },
  label: { type: String, required: true },
});

defineEmits(['update:modelValue']);
</script>
