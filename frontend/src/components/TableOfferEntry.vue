<template>
  <!--
    Aktive Einträge: helles Türkis, weiße Schrift (5,4:1).
    Inaktive Einträge (Alle Plätze vergeben / Suchanfrage inaktiv): ausgegraut (farbloses Grau mit diagonalen Streifen,
    Schrift gray-100 ab 5:1), roter Balken links, Werte durchgestrichen, Schild im Kopf.
    Keine Transparenz (die drückte den Kontrast unter 3:1). Farben: .mfb-inactive* in index.css.
  -->
  <tr class="mfb-row" :class="{ 'mfb-inactive-head': isInactive }">
    <!-- gleicher waagrechter Abstand wie die Spalten darunter (cPadding), damit Schild/Text bündig mit "ORT" stehen -->
    <td colspan="4" class="text-sm px-2 sm:px-6 py-2 text-white" :class="[isInactive ? '' : (isOwnEntry ? 'bg-gray-900' : 'bg-turq-600')]">
      <!-- links das Schild (nur inaktiv), rechts "Angebot von …" in einer dezent dunkleren Fläche -->
      <div class="flex flex-wrap items-center gap-2">
        <span v-if="isInactive" class="inline-block px-2.5 py-0.5 rounded bg-redfont-100 text-turq-600 font-semibold">
          {{ closedText }}
        </span>

        <span class="ml-auto px-2.5 py-0.5 rounded bg-black/25 ring-1 ring-white/10">
          <span v-if="isOwnEntry" aria-hidden="true">⮕ </span>{{ isOwnEntry ? ownPrefix : '' }} {{ headerText }} {{ isOwnEntry ? "(" : "von" }}
          <span class="text-base font-extrabold text-redfont-100" v-html="props.row.name"></span>
          {{ isOwnEntry ? ")" : "" }}
        </span>
      </div>
    </td>
  </tr>

  <tr class="mfb-row text-xs text-white uppercase" :class="isInactive ? 'mfb-inactive-head' : 'bg-turq-600'">
      <th scope="col" :class="cPadding">Ort</th>
      <th scope="col" :class="cPadding">Plätze</th>
      <th scope="col" :class="cPadding">Hin</th>
      <th scope="col" :class="cPadding">Retour</th>
  </tr>

  <tr class="mfb-row border-turq-600 border-b-2" :class="rowClass">
    <td :class="[cPadding, strikeClass]">{{ props.row.location }}</td>
    <td :class="[cPadding, strikeClass]">{{ props.row.seats }}</td>
    <td :class="[cPadding, strikeClass]">{{ formatDate(props.row.departure_time_towards) }}</td>
    <td :class="[cPadding, strikeClass]">{{ formatDate(props.row.departure_time_return) }}</td>
  </tr>

  <tr class="mfb-row border-turq-600" :class="rowClass">
    <td colspan="4" class="font-medium px-2 py-2 sm:px-6 sm:py-2">
      <span class="font-extrabold text-white">Anmerkungen: </span>
      <span v-html="props.row.remarks"></span>
    </td>
  </tr>

  <tr v-if="!store.formMode" class="mfb-row border-b-8 border-turq-600" :class="rowClass">
    <td colspan="4" class="text-right">
      <button v-if="store.loggedIn && props.ownEntries.includes(props.row.id)" :class="[buttonClass, isInactive ? 'border border-gray-300' : '']"
        @click="emitEdit(props.row.id)">Eigenen Eintrag editieren</button>
      <button v-else-if="!isInactive && store.loggedIn" :class="buttonClass" @click="sendRequest(props.row.type, props.row.id)">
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

const isInactive = computed(() => props.row.completed === 1);

// Aktiv: helles Türkis + weiße Schrift (Anmerkungen-Text gray-100, Label weiß fett). Inaktiv: ausgegraut, siehe .mfb-inactive.
const rowClass = computed(() => (isInactive.value ? 'mfb-inactive text-gray-100' : 'bg-turq-300 text-gray-100'));
const strikeClass = computed(() => (isInactive.value ? 'line-through' : 'text-white'));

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