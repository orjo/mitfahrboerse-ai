<template>
  <!-- Escape schließt das Fenster; beim Öffnen springt der Fokus ins erste Feld -->
  <div ref="dialog" class="relative z-10" aria-labelledby="modal-title" role="dialog" aria-modal="true"
    @keydown.esc="$emit('close-request-form')">
    <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
    <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
      <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
        <div
          class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
          <div class="bg-beige-300 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
            <div class="sm:flex sm:items-start">
              <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                <h3 class="text-base font-semibold leading-6 text-redfont-100" id="modal-title">Per E-Mail auf {{ formTitle }} reagieren</h3>
                <div class="mt-2">
                  <p class="text-sm text-gray-300">Deine E-Mail-Adresse wird nur der/dem Empfänger*in übermittelt. So könnt ihr euch
                    direkt über E-Mail austauschen.</p>

                  <form class="flex flex-col gap-4 mt-4 text-left" novalidate @submit.prevent="submit">
                    <FormField v-model="form.name" name="name" label="Name" :error="errors.name" />
                    <FormField v-model="form.subject" name="subject" label="Betreff" :error="errors.subject" />
                    <FormField v-model="form.text" name="text" label="Anfragetext" multiline :error="errors.text" />

                    <div class="flex justify-between">
                      <BaseButton variant="secondary" @click="$emit('close-request-form')">abbrechen</BaseButton>
                      <BaseButton type="submit" :disabled="sending">senden</BaseButton>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-beige-600 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6"></div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, computed, nextTick, onMounted } from "vue";
import { store } from '../store.js';
import { postForm } from '../lib/api.js';
import { validate, hasErrors } from '../lib/validate.js';
import FormField from './ui/FormField.vue';
import BaseButton from './ui/BaseButton.vue';

const props = defineProps(['type', 'id']);

const emit = defineEmits(['close-request-form', 'email-success', 'email-error']);

const form = reactive({ name: '', subject: '', text: '' });
const dialog = ref(null);

onMounted(() => {
  dialog.value?.querySelector('input, textarea')?.focus();
});
const errors = ref({});
const sending = ref(false);

const formTitle = computed(() => {
  return props.type === 'search' ? 'Mitfahrgelegenheitssuche' : 'Mitfahrgelegenheitsangebot';
});

const submit = async () => {
  errors.value = validate(form, {
    name: { label: 'Name', maxLength: 255 },
    subject: { label: 'Betreff', maxLength: 255 },
    text: { label: 'Anfragetext', maxLength: 255 },
  });

  if (hasErrors(errors.value)) {
    return;
  }

  sending.value = true;
  const { data } = await postForm('sendRequestMail', {
    id: props.id,
    type: props.type,
    email: store.email,
    code: store.code,
    ...form,
  });
  sending.value = false;

  if (data.success) {
    emit('email-success', data.data);
  } else {
    emit('email-error', data.message || 'Die E-Mail konnte leider nicht versendet werden.');
  }

  await nextTick();

  emit('close-request-form');
};
</script>
