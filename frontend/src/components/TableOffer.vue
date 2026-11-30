<template>
    <div class="max-w-full overflow-x-auto">
        <span class="text-redfont-100">Angebote Mitfahrgelegenheiten</span>
        <div v-if="offerRows.data.length <= 0" class="text-sm text-gray-300 font-thin italic">Derzeit noch keine Angebote</div>
        <table class="table-auto border-separate border-spacing-0 text-left w-full max-w-full text-sm rtl:text-right text-gray-300">
            <template v-for="row in offerRows.data" :key="row.id">
                <tbody :ref="(el) => entryRef[parseInt(row.id)] = el" class="shadow-md">
                    <TableOfferEntry 
                        :row="row"
                        :ownEntries="ownEntries"
                        @edit-entry="emitEdit('offer', id)"
                        @send-request="$emit('send-request', $event)"
                    />
                </tbody>

                <tr colspan="4"><td class="p-2"></td></tr>
            </template>
        </table>
        <div class="p-4"></div>

        <span class="text-redfont-100">Suchanfragen Mitfahrgelegenheiten</span>
        <div v-if="searchRows.data.length <= 0" class="text-sm text-gray-300 font-thin italic">Derzeit noch keine Anfragen</div>
        <table class="table-auto border-separate border-spacing-0 text-left w-full max-w-full text-sm rtl:text-right text-gray-300">
            <template v-for="row in searchRows.data" :key="row.id">
                <tbody :ref="(el) => entryRef[parseInt(row.id)] = el" class="shadow-md">
                    <TableOfferEntry 
                        :row="row"
                        :ownEntries="ownEntries"
                        @edit-entry="emitEdit('search', id)"
                        @send-request="$emit('send-request', $event)"
                    />
                </tbody>

                <tr colspan="4"><td class="p-2"></td></tr>
            </template>
        </table>
    </div>
</template>

<script setup>
    import { onMounted, ref, defineEmits, watch, defineExpose, nextTick } from 'vue';
    import { store } from '../store.js'; 
    import TableOfferEntry from './TableOfferEntry.vue';

    const emit = defineEmits(['edit-offer-entry', 'edit-search-entry', 'send-request']);

    const offerRows = ref({ data: [] });
    const searchRows = ref({ data: [] });
    let ownEntries = ref([]);
    const entryRef = ref({});
    let cPadding = ref('');

    cPadding.value = "px-2 py-2 sm:px-6 sm:py-4";

    onMounted(() => {
       fetchOffers();
    });

    const emitEdit = (mode, id) => {
        emit(`edit-${mode}-entry`, id);
    };

    const fetchOffers = async () => {
        let formData = new FormData();
        formData.append('formKey', 'fetchOffers');
        formData.append('email', store.email);
        formData.append('code', store.code);

        // reset
        ownEntries.value = [];

        const response = await fetch(store.API_URL, {
            method: 'POST',
            body: formData,
        });

        if (response.status === 503) {
            const res = await response.json().catch(() => ({}));

            if (res.closed) {
                store.setClosed(true, res.title || '', res.message || '');
            }

            return;
        }

        if (response.ok) {
            const res = await response.json();

            offerRows.value.data = res.data.result.filter((entry) => entry.type === 'offer');
            searchRows.value.data = res.data.result.filter((entry) => entry.type === 'search');

            const own = res.data.own_entries;

            for (const [key, value] of Object.entries(own)) {
                ownEntries.value.push(value);
            }

            if (own.hasOwnProperty('search')) {
                store.setOwnSearchEntryId(own.search);
            }

            if (own.hasOwnProperty('offer')) {
                store.setOwnOfferEntryId(own.offer);
            }
        }
    }

    watch(() => store.updateTime,
        () => {
            fetchOffers();
        }
    );

    const scrollToId = async(id) => {
        await nextTick();
        entryRef.value[id].scrollIntoView( { behavior: 'smooth' });
    };

    defineExpose({
        scrollToId,
    });
  </script>