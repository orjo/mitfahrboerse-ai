<template>
  <header id="header" ref="header"
    class="max-w-lg mx-auto text-xl text-white text-center flex justify-center items-center">
    <img
      src="https://whereswallowsflybackwards.wordpress.com/wp-content/uploads/2024/06/cropped-schwalben.webp?w=100" />
    Where Swallows Fly Backwards Mitfahrbörse
  </header>

  <main v-if="isOnline" class="bg-beige-300 max-w-2xl p-4 md:p-8 mx-auto my-4 rounded-lg shadow-2xl">
    <section v-if="showSendRequestForm">
      <SendRequestForm @close-request-form="onCloseRequestForm" @email-success="displayMessage"
        @email-error="displayErrorMessage" :id="requestFormId" :type="requestFormType" />
    </section>

    <section v-if="loginDisplay" class="text-sm font-thin leading-4">
      <Vueform ref="menu">
        <RadiogroupElement name="menu" view="tabs" :items="[
          { value: 'Login', label: 'Login' },
          { value: 'Register', label: 'Registrieren' }
        ]" default="Login" @change="handleMenu" />
      </Vueform>

      <div class="p-4"></div>

      <FormLogin v-if="loginDisplay == 'login'" :justregistered="justregistered" @switch-to-register="handleMenu" />

      <FormRegister v-else-if="loginDisplay == 'register'" @response="handleRegisterResponse" />
    </section>

    <section v-else class="text-xs font-thin leading-4 text-redfont-100">
      <Vueform>
 
        <ButtonElement @click="store.logout()" name="logout" :label="`Eingelogged als ${store.email}`"
          :columns="{ container: 12, label: 8, wrapper: 12 }" full> Logout </ButtonElement>
        <StaticElement name="spacer" tag="hr" />
      </Vueform>

      <div class="p-2"></div>

      <Vueform ref="messageDisplay" />

      <FormOfferEntry ref="entryController" @scroll-to-id="onScrollToId" />
    </section>

    <section v-if="store.initialized" class="pt-8 font-bold text-turq-600">
      <TableOffer ref="tableDisplay" @edit-offer-entry="onEditOfferEntry" @edit-search-entry="onEditSearchEntry"
        @send-request="onSendRequest" />
    </section>
  </main>

  <main v-else class="bg-beige-300 max-w-2xl p-4 md:p-8 mx-auto my-4 rounded-lg shadow-2xl">
    <div class="rounded-lg h-8 bg-turq-300"></div>
    <!-- Titel und Text kommen aus der Tabelle mfb_status (API filtert das HTML mit HTMLPurifier) -->
    <div class="closed-page text-gray-300 text-xl text-center rounded-lg p-8">
      <h2 v-if="store.closedTitle" class="text-redfont-100 text-2xl mb-4" v-html="store.closedTitle"></h2>
      <div v-if="store.closedMessage" v-html="store.closedMessage"></div>
      <div v-else>Die Mitfahrbörse ist derzeit geschlossen.</div>
    </div>
    <div class="rounded-lg h-8 bg-turq-600"></div>
  </main>

  <footer class="max-w-lg mx-auto flex justify-center text-white"></footer>
</template>

<script setup>
import { ref, computed, nextTick, watch, onMounted, onBeforeMount } from "vue";
import FormRegister from "./components/FormRegister.vue";
import FormLogin from "./components/FormLogin.vue";
import FormOfferEntry from "./components/FormOfferEntry.vue";
import TableOffer from "./components/TableOffer.vue";
import SendRequestForm from "./components/SendRequestForm.vue";
import { store } from "./store.js";

const isOnline = computed(() => !store.closed);
const response = ref({});
const messageDisplay = ref(null);
const menu = ref(null);
const header = ref(null);
const entryController = ref(null);
const tableDisplay = ref(null);
let loginDisplay = ref("login");
let justregistered = ref(false);
let showSendRequestForm = ref(false);
let requestFormType = ref('search');
let requestFormId = ref(null);


const handleRegisterResponse = async (response) => {
  if (response.data.success) {
    menu.value.el$("menu").update("Login");
    loginDisplay.value = "login";

    await nextTick();

    justregistered.value = true;
  }
};

const handleMenu = (event) => {
  justregistered.value = false;

  if (event == "Login") {
    loginDisplay.value = "login";
    menu.value.el$("menu").update("Login");
  } else if (event == "Register") {
    loginDisplay.value = "register";
    menu.value.el$("menu").update("Register");
  }
};

const onEditOfferEntry = (id) => {
  entryController.value.toggleForm('edit_offer', id);
}

const onEditSearchEntry = (id) => {
  entryController.value.toggleForm('edit_search', id);
}

const onSendRequest = (data) => {
  showSendRequestForm.value = !showSendRequestForm.value;
  requestFormType.value = data.type;
  requestFormId.value = data.id;
};

const onScrollToId = (id) => {
  tableDisplay.value.scrollToId(id);
}

const scrollToTop = () => {
  header.value.scrollIntoView({ behavior: 'smooth' });
}

const onCloseRequestForm = () => {
  showSendRequestForm.value = false;
}

const displayMessage = (message) => {
  scrollToTop();
  messageDisplay.value.messageBag.clear();
  messageDisplay.value.messageBag.append(message, 'message');
}

const displayErrorMessage = (message) => {
  scrollToTop();
  messageDisplay.value.messageBag.clear();
  messageDisplay.value.messageBag.append(message);
}

watch(
  () => store.loggedIn,
  (loggedIn) => {
    if (loggedIn) {
      loginDisplay.value = false;
    } else {
      loginDisplay.value = 'login';
    }
  }
)

watch(
  () => store.scrollToTopTrigger,
  () => {
    scrollToTop();
  }
)

onMounted(() => {
  const em = localStorage.getItem('userEmail');
  const cd = localStorage.getItem('userCode');
  if (em && (em.length > 5) && cd && (cd.length === 6)) {
    store.login(em, cd);
  } else {
    const params = new Proxy(new URLSearchParams(window.location.search), {
      get: (searchParams, prop) => searchParams.get(prop),
    });

    if (params.email && (params.email.length > 5) && params.code && (params.code.length === 6)) {
      // clear url params
      const url = new URL(window.location.href);
      url.search = ''; // remove all query parameters
      window.history.replaceState(null, '', url.toString());

      store.loginAndSaveData(params.email, params.code);
    }
  }

  store.setInitialized();
});

onBeforeMount(() => {
  store.setEnvApiUrl();
});
</script>

<style lang="css">
#logout__label {
  pointer-events: none !important;
}


.form-color-danger {
  color: blueviolet;
}
:root,
:before,
:after,
* {
  --vf-primary: #07bf9b;
  --vf-primary-darker: #06ac8b;
  --vf-color-danger: #6666AA;
  --vf-danger-lighter: #fee2e2;
  --vf-success: #10b981;
  --vf-success-lighter: #d1fae5;
}
</style>