<template>
  <!-- Schieberegler mit Zahl daneben (ersetzt den Vueform-Slider) -->
  <label class="flex items-center gap-4">
    <span class="text-redfont-100 w-16 shrink-0">{{ label }}</span>
    <input type="range" :name="name" :min="min" :max="max" step="1" :value="modelValue"
      class="w-full accent-turq-600 cursor-pointer"
      @input="$emit('update:modelValue', Number($event.target.value))" />
    <span class="shrink-0 min-w-[2rem] text-center px-2 py-0.5 rounded bg-turq-300 text-white text-sm">{{ modelValue }}</span>
  </label>
</template>

<script setup>
defineProps({
  modelValue: { type: Number, default: 1 },
  name: { type: String, required: true },
  label: { type: String, required: true },
  min: { type: Number, default: 1 },
  max: { type: Number, default: 10 },
});

defineEmits(['update:modelValue']);
</script>
