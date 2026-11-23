<template>
  <div class="relative z-10" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
    <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
      <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
        <div
          class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
          <div class="bg-beige-300 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
            <div class="sm:flex sm:items-start">
              <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
                <h3 class="text-base font-semibold leading-6 text-redfont-100" id="modal-title">Per E-Mail auf {{ formTitle }} reagieren</h3>
                <div class="mt-2">
                  <p class="text-sm text-gray-300">Deine E-Mail-Adresse wird nur der/dem Empfänger*in übermittelt. So könnt ihr euch
                    direkt über E-Mail austauschen.</p>

                  <Vueform
                    ref="form$"
                    form-key="sendRequestMail"
                    size="md"
                    :endpoint="store.API_URL"
                    method="post"
                    @response="handleResponse"
                  >
                    <HiddenElement name="id" :default="props.id" />
                    <HiddenElement name="type" :default="props.type" />
                    <HiddenElement name="email" :default="store.email" />
                    <HiddenElement name="code" :default="store.code" />

                    <TextElement name="name" placeholder="Name" rules="max:255"></TextElement>
                    <TextElement name="subject" placeholder="Betreff" rules="max:255"></TextElement>
                    <TextareaElement name="text" placeholder="Anfragetext" rules="max:255"></TextareaElement>

                    <ButtonElement name="cancel" secondary align="left" :columns="6" @click="$emit('close-request-form')"> abbrechen </ButtonElement>
                    <ButtonElement name="submit" align="right" :columns="6" submits> senden </ButtonElement>
                  </Vueform>

                </div>
              </div>
            </div>
          </div>

          <div class="bg-beige-600 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
            <!-- <Vueform ref="buttonForm$">
              <ButtonElement name="cancel" secondary align="left" :columns="6" @click="$emit('close-request-form')"> abbrechen </ButtonElement>
              <ButtonElement name="submit" align="right" :columns="6" @click="submitRequestForm"> senden </ButtonElement>
            </Vueform> -->
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, nextTick } from "vue";
import { store } from '../store.js';

const form$ = ref(null);

const props = defineProps(['type', 'id']);

const emit = defineEmits(['close-request-form', 'email-success', 'email-error']);

const formTitle = computed(() => {
  return props.type === 'search' ? 'Mitfahrgelegenheitssuche' : 'Mitfahrgelegenheitsangebot';
});

const handleResponse = async(response) => {
  if (response.data.success) {
    emit('email-success', response.data.data);
  } else {
    emit('email-error', response.data.message);
  }

  await nextTick();

  emit('close-request-form');
}
</script>