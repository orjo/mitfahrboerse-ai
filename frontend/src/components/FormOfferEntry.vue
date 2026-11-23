<template>
    <Vueform
      v-if="showOfferForm"
      ref="form$"
      form-key="entryForm"
      size="md"
      :endpoint="store.API_URL"
      method="post"
      @response="handleResponse"
      :display-errors="showMessageBag"
      validate-on=""
    >
        <HiddenElement name="id" :default="null" />
        <HiddenElement name="email" :default="store.email" />
        <HiddenElement name="code" :default="store.code" />
        <HiddenElement name="type" default="search" />
        <StaticElement name="title" :content="formTitle" tag="h4" />
        <StaticElement name="text" add-class="text-gray-300">Bitte hier die Infos zu deiner Hin- und Rückfahrt zum bzw. vom Swallows angeben. Die Angabe eines Namens ist natürlich freiwillig und kann einfach nur ein Vorname oder Spitzname sein.</StaticElement>
        <TextElement name="name" placeholder="Name" rules="" :columns="defaultColumn"></TextElement>
        <TextElement name="location" placeholder="Ort" rules="required|max:255" :columns="defaultColumn"></TextElement>
        <DateElement name="departure_time_towards" placeholder="Abfahrtszeit (ca.)" :date="true" :time="true" :min="TOWARDS_MIN" :max="TOWARDS_MAX" rules="required" :columns="defaultColumn"></DateElement>
        <DateElement name="departure_time_return" placeholder="Rückfahrzeit (ca.)" :date="true" :time="true" :min="RETURN_MIN" :max="RETURN_MAX" rules="required" :columns="defaultColumn"></DateElement>
        <StaticElement name="spacer" />
        <SliderElement name="seats" label="Plätze" :default="1" :min="1" :max="10" :columns="{ container: 6, label: 4, wrapper: 12 }" />
        <ToggleElement v-if="!isNewEntry" name="completed" :columns="6" align="right" :labels="{ on: 'Ja', off: 'Nein' }" :true-value="1" :false-value="0">{{ doneMessage }}</ToggleElement>
        <StaticElement name="spacer" />
        <TextareaElement name="remarks" placeholder="Sonstige Anmerkungen" rules="max:255" :columns="{ container: 12 }"></TextareaElement>
        <ButtonElement name="cancel" @click="toggleForm" secondary :columns="6" align="left"> abbrechen </ButtonElement>
        <ButtonElement name="submit" submits :columns="6" align="right"> absenden </ButtonElement>
    </Vueform>

    <Vueform v-if="!showOfferForm" ref="bForm$" :display-errors="showMessageBag">
      <ButtonElement v-if="!store.ownSearchEntryId" name="submit" @click="toggleForm('search')" secondary align="center" :columns="defaultColumn"> Mitfahrgelegenheit suchen </ButtonElement>
      <ButtonElement v-if="!store.ownOfferEntryId" name="submit" @click="toggleForm('offer')" secondary align="center" :columns="defaultColumn"> Mitfahrgelegenheit anbieten </ButtonElement>
      <ButtonElement v-if="store.ownSearchEntryId" name="submit" @click="toggleForm('edit_search')" secondary align="center" :columns="defaultColumn"> Eigene Suchanfrage editieren </ButtonElement>
      <ButtonElement v-if="store.ownOfferEntryId" name="submit" @click="toggleForm('edit_offer')" secondary align="center" :columns="defaultColumn"> Eigenes Angebot editieren </ButtonElement>
    </Vueform>
  </template>
  
  <script setup>
      import { ref, nextTick, defineExpose, computed } from 'vue';
      import { store } from '../store.js';
      import { TOWARDS_MIN, TOWARDS_MAX, RETURN_MIN, RETURN_MAX } from '../config.js';

      const form$ = ref(null);
      const bForm$ = ref(null);
      let showOfferForm = ref(false);
      let formTitle = ref('');
      let showMessageBag = ref(false);
      const formMode = ref(null);

      const defaultColumn = {
        default: { container: 12 },
        sm: { container: 6 },
      };

      const isNewEntry = computed(() => {
        return ['search', 'offer'].includes(formMode.value);
      });

      const doneMessage = computed(() => {
        return ['edit_offer', 'offer'].includes(formMode.value) ? 'Alle Plätze vergeben' : 'Anfrage erledigt';
      });

      const toggleForm = async(mode, id = null) => {
        showOfferForm.value = !showOfferForm.value;

        store.setFormMode(showOfferForm.value);

        if (!showOfferForm.value) {
          return;
        }

        await nextTick();

        formMode.value = mode;

        if (mode === 'search') {
          formTitle.value = 'Suchanfrage Mitfahrgelegenheit';

          form$.value.update({
            type: 'search',
          });
        } else if (mode === 'offer') {
          formTitle.value = 'Mitfahrgelegenheit anbieten';

          form$.value.update({
            type: 'offer',
          });
        } else if (mode === 'edit_search') {
          formTitle.value = 'Eigene Suchanfrage editieren';

          form$.value.update({
            type: 'edit_search',
          });

          loadEntryData(mode);
        } else if (mode === 'edit_offer') {
          formTitle.value = 'Eigenes Angebot editieren';
          
          form$.value.update({
            type: 'edit_offer',
          });

          loadEntryData(mode);
        }
      };
  
      const emit = defineEmits(['scroll-to-id']);

      const handleResponse = async(response) => {
          if (response.status === 200) {
            toggleForm();
          }
          
          await nextTick();

          if (response.data.success) {
            showMessageBag.value = false;

            store.touch();

            setTimeout(() => {
              emit('scroll-to-id', response.data.data);
            }, 200);

          } else {
            showMessageBag.value = true;
            bForm$.value.messageBag.append(response.data.message);
          }
      }

      const loadEntryData = async(mode) => {
        const id = mode === 'edit_search' ? store.ownSearchEntryId : store.ownOfferEntryId;
        
        let formData = new FormData();
        formData.append('formKey', 'fetchSingleEntry');
        formData.append('email', store.email);
        formData.append('code', store.code);
        formData.append('id', id);

        const response = await fetch(store.API_URL, {
            method: 'POST',
            body: formData,
        });

        if (response.ok) {
          const res = await response.json();
          res.data.type = res.data.type === "search" ? "edit_search" : "edit_offer";

          res.data.departure_time_towards = res.data.departure_time_towards.slice(0, -3);
          res.data.departure_time_return = res.data.departure_time_return.slice(0, -3);

          form$.value.update(res.data);

          await nextTick();

          store.setScrollToTopTrigger();
        }
      }

      defineExpose({
        toggleForm,
      });
  </script>