<template>
  <form class="flex flex-col gap-4" novalidate @submit.prevent="send('register')">
    <p class="text-sm text-gray-300">
      Um die Mitfahrbörse nutzen zu können, bitten wir dich, deine E-Mail-Adresse zu
      bestätigen. Du erhältst in Folge eine E-Mail mit dem Code für den Login. Das ist auch alles,
      was wir von deinen Daten brauchen. Deine E-Mail-Adresse wird anderen nie
      angezeigt. Erst wenn du mit anderen Nutzer*innen in Kontakt trittst, sehen ausschließlich diese deine E-Mail-Adresse.
    </p>

    <FormMessages :text="message" type="error" />

    <FormField v-model="form.email" name="email" label="E-Mail" type="email" autocomplete="email" :error="errors.email" />

    <div class="flex justify-between gap-4">
      <BaseButton variant="secondary" :disabled="sending" @click="send('resendRegisterEmail')">E-Mail erneut zusenden</BaseButton>
      <BaseButton type="submit" :disabled="sending">registrieren</BaseButton>
    </div>
  </form>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { store } from '../store.js';
import { postForm } from '../lib/api.js';
import { validate, hasErrors } from '../lib/validate.js';
import FormField from './ui/FormField.vue';
import BaseButton from './ui/BaseButton.vue';
import FormMessages from './ui/FormMessages.vue';

const emit = defineEmits(['response']);

const form = reactive({ email: '' });
const errors = ref({});
const message = ref('');
const sending = ref(false);

// formKey: 'register' (neu registrieren) oder 'resendRegisterEmail' (Code noch einmal schicken)
const send = async (formKey) => {
  message.value = '';
  errors.value = validate(form, {
    email: { label: 'E-Mail', required: true, email: true },
  });

  if (hasErrors(errors.value)) {
    return;
  }

  sending.value = true;
  const { data } = await postForm(formKey, { email: form.email.trim() });
  sending.value = false;

  if (data.success) {
    store.setEmail(form.email.trim());
    emit('response', data);
  } else {
    message.value = data.message || 'Das hat leider nicht geklappt.';
  }
};
</script>
