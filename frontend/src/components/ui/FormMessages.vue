<template>
  <!-- Rückmeldungen der API über bzw. unter einem Formular (Erfolg oder Fehler) -->
  <div v-if="text" :role="type === 'error' ? 'alert' : 'status'" class="px-3 py-2 rounded bg-turq-600" :class="type === 'error' ? 'text-redfont-50' : 'text-gray-300'">
    {{ text }}
  </div>
</template>

<script setup>
defineProps({
  text: { type: String, default: '' },
  // 'success' oder 'error'
  type: { type: String, default: 'success' },
});
</script>
