<template>
  <Vueform
    ref="form$"
    form-key="login"
    size="md"
    :endpoint="store.API_URL"
    method="post"
    @response="handleResponse"
    :display-errors="showMessageBag"
  >
    <StaticElement v-if="justregistered" name="text_justregistered" class="text-sm text-gray-300">
      Danke fürs Registrieren! Du solltest in Kürze eine E-mail mit deinem Login-Code
      erhalten.
    </StaticElement>

    <TextElement name="email" placeholder="E-Mail" rules="required|email" />

    <TextElement input-type="password" name="code" placeholder="Code" rules="required" autocomplete="current-password"/>

    <ButtonElement name="changeToRegister" align="left" @click="switchToRegister" :columns="6"> Code vergessen? </ButtonElement>

    <ButtonElement name="submit" align="right" submits :columns="6"> login </ButtonElement>
  </Vueform>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { store } from "../store.js";

const form$ = ref(null);
const currentEmail = ref('');

const props = defineProps(["justregistered"]);
const emit = defineEmits(["response", "switch-to-register"]);

let showMessageBag = ref(false);

const handleResponse = (response) => {
  if (response.data.loggedIn) {
    store.loginAndSaveData(form$.value.data.email, form$.value.data.code);
  } else {
    store.logout();
    showMessageBag.value = true;
    form$.value.messageBag.append(response.data.errorMessage);
  }
};

const switchToRegister = () => {
  emit('switch-to-register', 'Register');
};

onMounted(() => {
  form$.value.update({
    email: store.email,
  });
});
</script>
