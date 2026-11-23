<template>
  <Vueform
    ref="form$"
    :form-key="formKey"
    size="md"
    :endpoint="store.API_URL"
    method="post"
    @response="handleResponse"
    :display-errors="showMessageBag"
    validate-on=""
  >
    <StaticElement name="text_register" class="text-sm text-gray-300">
      Um die Mitfahrbörse nutzen zu können, bitten wir dich, deine E-Mail-Adresse zu
      bestätigen. Du erhältst in Folge eine E-Mail mit dem Code für den Login. Das ist auch alles, 
      was wir von deinen Daten brauchen. Deine E-Mail-Adresse wird anderen nie
      angezeigt. Erst wenn du mit anderen Nutzer*innen in Kontakt trittst, sehen ausschließlich diese deine E-Mail-Adresse.
    </StaticElement>

    <TextElement name="email" placeholder="E-Mail" rules="required|email" />

    <GroupElement name="buttons">
      <ButtonElement name="resendEmail" align="left" @click="resendEmail" :columns="defaultColumn" secondary>E-Mail erneut zusenden</ButtonElement>
      <ButtonElement name="submit" align="right" @click="register" :columns="defaultColumn"> registrieren </ButtonElement>
    </GroupElement>
  </Vueform>
</template>

<script setup>
    import { ref, nextTick, watch } from 'vue';
    import { store } from '../store.js'; 

    const form$ = ref(null);
    let showMessageBag = ref(false);
    let formKey = ref('register');
    const emit = defineEmits(['response']);

    const defaultColumn = {
      default: { container: 6 },
      sm: { container: 6 },
    };

    const register = async() => {
      formKey.value = 'register';
      await nextTick();
      form$.value.submit();
    }

    const resendEmail = async() => {
      formKey.value = 'resendRegisterEmail';
      await nextTick();

      form$.value.submit();
    }

    const handleResponse = (response) => {
        if (response.data.success) {
            emit('response', response);
            store.setEmail(form$.value.data.email);

            showMessageBag.value = false;
        } else {
          showMessageBag.value = true;
          form$.value.messageBag.append(response.data.message);
        }
    }
</script>
