<template>
  <form class="flex flex-col gap-4" novalidate @submit.prevent="submit">
    <p v-if="justregistered" class="text-sm text-gray-300">
      Danke fürs Registrieren! Du solltest in Kürze eine E-mail mit deinem Login-Code
      erhalten.
    </p>

    <FormMessages :text="message" type="error" />

    <FormField v-model="form.email" name="email" label="E-Mail" type="email" autocomplete="email" :error="errors.email" />

    <FormField v-model="form.code" name="code" label="Code" type="password" autocomplete="current-password" :error="errors.code" />

    <div class="flex justify-between">
      <BaseButton @click="switchToRegister">Code vergessen?</BaseButton>
      <BaseButton type="submit" :disabled="sending">login</BaseButton>
    </div>
  </form>
</template>

<script setup>
import { reactive, ref, onMounted } from "vue";
import { store } from "../store.js";
import { postForm } from "../lib/api.js";
import { validate, hasErrors } from "../lib/validate.js";
import FormField from "./ui/FormField.vue";
import BaseButton from "./ui/BaseButton.vue";
import FormMessages from "./ui/FormMessages.vue";

defineProps(["justregistered"]);
const emit = defineEmits(["switch-to-register"]);

const form = reactive({ email: '', code: '' });
const errors = ref({});
const message = ref('');
const sending = ref(false);

const submit = async () => {
  message.value = '';
  errors.value = validate(form, {
    email: { label: 'E-Mail', required: true, email: true },
    code: { label: 'Code', required: true },
  });

  if (hasErrors(errors.value)) {
    return;
  }

  sending.value = true;
  const { data } = await postForm('login', { email: form.email.trim(), code: form.code.trim() });
  sending.value = false;

  if (data.loggedIn) {
    store.loginAndSaveData(form.email.trim(), form.code.trim());
  } else {
    store.logout();
    message.value = data.errorMessage || 'Login fehlgeschlagen.';
  }
};

const switchToRegister = () => {
  emit('switch-to-register', 'Register');
};

onMounted(() => {
  form.email = store.email;
});
</script>
