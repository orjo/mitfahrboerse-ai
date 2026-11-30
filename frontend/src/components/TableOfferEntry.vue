<template>
  <tr>
    <td colspan="4" class="text-sm px-2 py-2" :class="[isOwnEntry ? 'bg-gray-900' : 'bg-turq-600']">
      <template v-if="props.row.completed === 1">
        <span class="p-[2px] mr-2 rounded opacity-80 bg-red-900 shadow-inner">
          {{ closedText }}
        </span>
      </template>

      <span v-if="isOwnEntry" aria-hidden="true">⮕ </span>{{ isOwnEntry ? ownPrefix : '' }} {{ headerText }} {{ isOwnEntry ? "(" : "von" }}
      <span class="text-base font-extrabold text-redfont-100" v-html="props.row.name"></span>
      {{ isOwnEntry ? ")" : "" }}
    </td>
  </tr>

  <tr class="text-xs text-white uppercase bg-turq-600 opacity-100">
      <th scope="col" :class="cPadding">Ort</th>
      <th scope="col" :class="cPadding">Plätze</th>
      <th scope="col" :class="cPadding">Hin</th>
      <th scope="col" :class="cPadding">Retour</th>
  </tr>

  <tr class="bg-turq-300 border-turq-600 border-b-2" :class="[props.row.completed === 1 ? 'opacity-50' : 'opacity-75']">
    <td :class="cPadding">{{ props.row.location }}</td>
    <td :class="cPadding">{{ props.row.seats }}</td>
    <td :class="cPadding">{{ formatDate(props.row.departure_time_towards) }}</td>
    <td :class="cPadding">{{ formatDate(props.row.departure_time_return) }}</td>
  </tr>

  <tr class="bg-turq-300 border-turq-600" :class="[props.row.completed === 1 ? 'opacity-50' : 'opacity-75']">
    <td colspan="4" class="font-medium text-gray-300 text-white px-2 py-2 sm:px-6 sm:py-2">
      <span class="font-extrabold text-black">Anmerkungen: </span>
      <span v-html="props.row.remarks"></span>
    </td>
  </tr>

  <tr v-if="!store.formMode" class="border-b-8 bg-turq-300 border-turq-600" :class="[props.row.completed === 1 ? 'opacity-50' : 'opacity-75']">
    <td colspan="4" class="text-right">
      <button v-if="store.loggedIn && props.ownEntries.includes(props.row.id)" :class="buttonClass"
        @click="emitEdit(props.row.id)">Eigenen Eintrag editieren</button>
      <button v-else-if="props.row.completed !==1 && store.loggedIn" :class="buttonClass" @click="sendRequest(props.row.type, props.row.id)">
        {{ props.row.type === 'search' ? 'Antwort senden' : 'Anfrage senden' }}
      </button>
    </td>
  </tr>
</template>

<script setup>
import { ref, computed } from 'vue';
import { store } from '../store.js';

const props = defineProps(["row", "ownEntries"]);
const emit = defineEmits(['edit-entry', 'send-request']);

let cPadding = ref('');
let buttonClass = ref('');
let closedText = ref('');
let headerText = ref('');

let ownPrefix = ref('');

let isOwnEntry = computed(() => {
  return props.ownEntries.includes(props.row.id)
});

closedText.value = props.row.type === 'offer' ? 'Alle Plätze vergeben' : 'Suchanfrage inaktiv';
headerText.value = props.row.type === 'offer' ? 'Angebot' : 'Suchanfrage';
ownPrefix.value = props.row.type === 'offer' ? 'Dein eigenes' : 'Deine eigene';

cPadding.value = "px-2 py-2 sm:px-6 sm:py-4";
buttonClass.value = "bg-turq-600 text-gray-200 font-bold py-2 px-4 mx-4 my-2 rounded hover:scale-110";

const emitEdit = (id) => {
  emit('edit-entry', id);
};

const sendRequest = (type, id) => {
  emit('send-request', { type, id });
};

const formatDate = (d) => {
  const df = new Date(d);
  return `${df.getDate()}. ${df.getMonth() + 1}. ${df.toLocaleTimeString("de-AT").slice(0, -3)}`;
};
</script>