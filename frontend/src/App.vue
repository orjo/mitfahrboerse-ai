<template>
  <header id="header" ref="header"
    class="max-w-lg mx-auto text-xl text-white text-center flex justify-center items-center">
    <img alt=""
      src="https://whereswallowsflybackwards.wordpress.com/wp-content/uploads/2024/06/cropped-schwalben.webp?w=100" />
    Where Swallows Fly Backwards Mitfahrbörse
  </header>

  <main v-if="isOnline" class="bg-beige-300 max-w-2xl p-4 md:p-8 mx-auto my-4 rounded-lg shadow-2xl">
    <section v-if="showSendRequestForm">
      <SendRequestForm @close-request-form="onCloseRequestForm" @email-success="displayMessage"
        @email-error="displayErrorMessage" :id="requestFormId" :type="requestFormType" />
    </section>

    <section v-if="loginDisplay" class="text-sm font-thin leading-4">
      <!-- Umschalter Login / Registrieren -->
      <div class="grid grid-cols-2 rounded overflow-hidden border border-turq-600 text-base leading-6" role="group" aria-label="Login oder Registrieren">
        <button v-for="tab in tabs" :key="tab.value" type="button" :aria-pressed="loginDisplay === tab.value ? 'true' : 'false'"
          class="py-1.5 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-4px] focus-visible:outline-turq-300"
          :class="loginDisplay === tab.value ? 'bg-turq-600 text-white' : 'bg-white text-black hover:bg-gray-100'"
          @click="handleMenu(tab.value)">{{ tab.label }}</button>
      </div>

      <div class="p-4"></div>

      <FormLogin v-if="loginDisplay == 'login'" class="text-base leading-6" :justregistered="justregistered" @switch-to-register="handleMenu" />

      <FormRegister v-else-if="loginDisplay == 'register'" class="text-base leading-6" @response="handleRegisterResponse" />
    </section>

    <section v-else class="text-xs font-thin leading-4 text-redfont-100">
      <div class="grid grid-cols-3 items-center gap-4 text-base leading-6">
        <span class="col-span-2 break-all">Eingelogged als {{ store.email }}</span>
        <BaseButton class="w-full" @click="store.logout()">Logout</BaseButton>
      </div>
      <hr class="mt-4 border-turq-600" />

      <div class="p-2"></div>

      <FormMessages class="mb-4 text-base leading-6" :text="message.text" :type="message.type" />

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
import { ref, reactive, computed, nextTick, watch, onMounted, onBeforeMount } from "vue";
import FormRegister from "./components/FormRegister.vue";
import FormLogin from "./components/FormLogin.vue";
import FormOfferEntry from "./components/FormOfferEntry.vue";
import TableOffer from "./components/TableOffer.vue";
import SendRequestForm from "./components/SendRequestForm.vue";
import BaseButton from "./components/ui/BaseButton.vue";
import FormMessages from "./components/ui/FormMessages.vue";
import { store } from "./store.js";

const isOnline = computed(() => !store.closed);
const header = ref(null);
const entryController = ref(null);
const tableDisplay = ref(null);
const loginDisplay = ref("login");
const justregistered = ref(false);
const showSendRequestForm = ref(false);
const requestFormType = ref('search');
const requestFormId = ref(null);
// Rückmeldung oben im eingeloggten Bereich (z.B. nach dem Senden einer Anfrage)
const message = reactive({ text: '', type: 'success' });

const tabs = [
  { value: 'login', label: 'Login' },
  { value: 'register', label: 'Registrieren' },
];

const handleRegisterResponse = async (data) => {
  if (data.success) {
    loginDisplay.value = "login";

    await nextTick();

    justregistered.value = true;
  }
};

// akzeptiert 'login'/'register' (Tabs) und 'Login'/'Register' (Link "Code vergessen?")
const handleMenu = (tab) => {
  justregistered.value = false;
  loginDisplay.value = String(tab).toLowerCase() === 'register' ? 'register' : 'login';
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

const displayMessage = (text) => {
  scrollToTop();
  message.text = text;
  message.type = 'success';
}

const displayErrorMessage = (text) => {
  scrollToTop();
  message.text = text;
  message.type = 'error';
}

watch(
  () => store.loggedIn,
  (loggedIn) => {
    message.text = '';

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

