<script setup lang="ts">
// The client agreement reminder: shown to the company OWNER at every sign-in until they sign.
// "Remind me next time" hides it for the rest of this sign-in only.
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
const page = usePage()
const info = computed(() => (page.props as any).clientAgreement as { due: boolean; company: string; remind: boolean } | null)
const onAgreementPage = computed(() => (page.url || '').startsWith('/agreement'))
const open = ref(false)
watch([info, onAgreementPage], () => { open.value = !!info.value?.remind && !onAgreementPage.value }, { immediate: true })

function later() {
  open.value = false
  router.post('/agreement/later', {}, { preserveScroll: true, preserveState: true })
}
</script>

<template>
  <VDialog v-model="open" max-width="520" persistent>
    <VCard>
      <div class="car-band" />
      <VCardTitle class="pt-5 d-flex align-center gap-2"><VIcon icon="mdi-file-sign" color="primary" /> Please sign your client agreement</VCardTitle>
      <VCardText>
        <p class="mb-2">As the owner of <strong>{{ info?.company }}</strong>, you are asked to read and sign the Mkhaya client agreement: the subscription terms, the service levels we commit to, and how we protect your data under POPIA.</p>
        <p class="text-medium-emphasis mb-0">It takes about five minutes. Until it is signed, you are reminded each time you sign in.</p>
      </VCardText>
      <VCardActions class="px-6 pb-5 flex-wrap gap-2">
        <VBtn variant="text" @click="later">Remind me next time</VBtn>
        <VSpacer />
        <VBtn color="primary" variant="flat" prepend-icon="mdi-draw" @click="open = false; router.visit('/agreement')">Read and sign</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>

<style scoped>
.car-band { height: 5px; background: linear-gradient(90deg, #6A0DAD 0 60%, #E4C746 60% 80%, #00CED1 80%); }
</style>
