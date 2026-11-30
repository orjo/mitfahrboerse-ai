<template>
  <form v-if="showOfferForm" class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-4 text-base leading-6" novalidate
    @submit.prevent="submit">
    <h4 class="sm:col-span-2 text-lg text-redfont-100">{{ formTitle }}</h4>
    <p class="sm:col-span-2 text-gray-300">Bitte hier die Infos zu deiner Hin- und Rückfahrt zum bzw. vom Swallows angeben. Die Angabe eines Namens ist natürlich freiwillig und kann einfach nur ein Vorname oder Spitzname sein.</p>

    <FormField v-model="form.name" name="name" label="Name" :error="errors.name" />
    <FormField v-model="form.location" name="location" label="Ort" :error="errors.location" />

    <DateTimeField v-model="form.departure_time_towards" name="departure_time_towards" label="Abfahrtszeit (ca.)"
      :min="towardsMin" :max="towardsMax" :error="errors.departure_time_towards" />
    <DateTimeField v-model="form.departure_time_return" name="departure_time_return" label="Rückfahrzeit (ca.)"
      :min="returnMin" :max="returnMax" :error="errors.departure_time_return" />

    <div class="pt-4">
      <RangeSlider v-model="form.seats" name="seats" label="Plätze" :min="1" :max="10" />
    </div>
    <div class="pt-4 sm:text-right">
      <SwitchToggle v-if="!isNewEntry" v-model="form.completed" :label="doneMessage" />
    </div>

    <div class="sm:col-span-2">
      <FormField v-model="form.remarks" name="remarks" label="Sonstige Anmerkungen" multiline :error="errors.remarks" />
    </div>

    <div class="sm:col-span-2 flex justify-between">
      <BaseButton variant="secondary" @click="toggleForm()">abbrechen</BaseButton>
      <BaseButton type="submit" :disabled="sending">absenden</BaseButton>
    </div>
  </form>

  <div v-else class="flex flex-col gap-4 text-base leading-6">
    <FormMessages :text="message" type="error" />

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 justify-items-center">
      <BaseButton v-if="!store.ownSearchEntryId" variant="secondary" @click="toggleForm('search')">Mitfahrgelegenheit suchen</BaseButton>
      <BaseButton v-if="!store.ownOfferEntryId" variant="secondary" @click="toggleForm('offer')">Mitfahrgelegenheit anbieten</BaseButton>
      <BaseButton v-if="store.ownSearchEntryId" variant="secondary" @click="toggleForm('edit_search')">Eigene Suchanfrage editieren</BaseButton>
      <BaseButton v-if="store.ownOfferEntryId" variant="secondary" @click="toggleForm('edit_offer')">Eigenes Angebot editieren</BaseButton>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, computed, nextTick } from 'vue';
import { store } from '../store.js';
import { postForm, toDbDateTime, toInputDateTime } from '../lib/api.js';
import { validate, hasErrors } from '../lib/validate.js';
import { TOWARDS_MIN, TOWARDS_MAX, RETURN_MIN, RETURN_MAX } from '../config.js';
import FormField from './ui/FormField.vue';
import DateTimeField from './ui/DateTimeField.vue';
import BaseButton from './ui/BaseButton.vue';
import FormMessages from './ui/FormMessages.vue';
import RangeSlider from './ui/RangeSlider.vue';
import SwitchToggle from './ui/SwitchToggle.vue';

const emit = defineEmits(['scroll-to-id']);

// Zeitfenster aus config.js im Format des Datumsfelds (JJJJ-MM-TTTHH:MM)
const towardsMin = toInputDateTime(TOWARDS_MIN);
const towardsMax = toInputDateTime(TOWARDS_MAX);
const returnMin = toInputDateTime(RETURN_MIN);
const returnMax = toInputDateTime(RETURN_MAX);

const emptyForm = () => ({
  id: '',
  type: 'search',
  name: '',
  location: '',
  departure_time_towards: '',
  departure_time_return: '',
  seats: 1,
  completed: 0,
  remarks: '',
});

const form = reactive(emptyForm());
const errors = ref({});
const message = ref('');
const sending = ref(false);
const showOfferForm = ref(false);
const formTitle = ref('');
const formMode = ref(null);

const isNewEntry = computed(() => ['search', 'offer'].includes(formMode.value));

const doneMessage = computed(() => {
  return ['edit_offer', 'offer'].includes(formMode.value) ? 'Alle Plätze vergeben' : 'Anfrage erledigt';
});

const TITLES = {
  search: 'Suchanfrage Mitfahrgelegenheit',
  offer: 'Mitfahrgelegenheit anbieten',
  edit_search: 'Eigene Suchanfrage editieren',
  edit_offer: 'Eigenes Angebot editieren',
};

const toggleForm = async (mode) => {
  showOfferForm.value = !showOfferForm.value;

  store.setFormMode(showOfferForm.value);

  if (!showOfferForm.value) {
    return;
  }

  Object.assign(form, emptyForm(), { type: mode });
  errors.value = {};
  message.value = '';
  formMode.value = mode;
  formTitle.value = TITLES[mode];

  await nextTick();

  if (mode === 'edit_search' || mode === 'edit_offer') {
    loadEntryData(mode);
  }
};

const submit = async () => {
  errors.value = validate(form, {
    name: { label: 'Name', maxLength: 255 },
    location: { label: 'Ort', required: true, maxLength: 255 },
    departure_time_towards: { label: 'Abfahrtszeit (ca.)', required: true, min: towardsMin, max: towardsMax },
    departure_time_return: { label: 'Rückfahrzeit (ca.)', required: true, min: returnMin, max: returnMax },
    remarks: { label: 'Sonstige Anmerkungen', maxLength: 255 },
  });

  if (hasErrors(errors.value)) {
    return;
  }

  sending.value = true;
  const { status, data } = await postForm('entryForm', {
    ...form,
    email: store.email,
    code: store.code,
    departure_time_towards: toDbDateTime(form.departure_time_towards),
    departure_time_return: toDbDateTime(form.departure_time_return),
  });
  sending.value = false;

  if (status === 200) {
    toggleForm();
  }

  await nextTick();

  if (data.success) {
    message.value = '';
    store.touch();

    setTimeout(() => {
      emit('scroll-to-id', data.data);
    }, 200);
  } else {
    message.value = data.message || data.errorMessage || 'Speichern hat leider nicht geklappt.';
  }
};

const loadEntryData = async (mode) => {
  const id = mode === 'edit_search' ? store.ownSearchEntryId : store.ownOfferEntryId;

  const { ok, data } = await postForm('fetchSingleEntry', {
    email: store.email,
    code: store.code,
    id,
  });

  if (ok && data.data) {
    const entry = data.data;

    Object.assign(form, {
      id: entry.id,
      type: mode,
      name: entry.name,
      location: entry.location,
      departure_time_towards: toInputDateTime(entry.departure_time_towards),
      departure_time_return: toInputDateTime(entry.departure_time_return),
      seats: Number(entry.seats),
      completed: Number(entry.completed),
      remarks: entry.remarks,
    });

    await nextTick();

    store.setScrollToTopTrigger();
  }
};

defineExpose({
  toggleForm,
});
</script>
