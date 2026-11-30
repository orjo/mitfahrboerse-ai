<template>
  <button :type="type" :disabled="disabled"
    class="px-3.5 py-1.5 rounded border text-white transition-transform duration-150 hover:scale-105 disabled:opacity-60 disabled:hover:scale-100
      focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
    :class="variant === 'secondary' ? 'bg-turq-300 border-gray-200' : 'bg-turq-600 border-turq-600'">
    <slot />
  </button>
</template>

<script setup>
// primary = Dunkeltürkis (z.B. "absenden", "Logout"), secondary = helleres Türkis mit hellem Rand (z.B. "abbrechen")
defineProps({
  variant: { type: String, default: 'primary' },
  type: { type: String, default: 'button' },
  disabled: { type: Boolean, default: false },
});
</script>
