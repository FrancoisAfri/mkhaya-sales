<script setup lang="ts">
// The Mkhaya client agreement: the company owner reads it and signs it here. Once signed, the page shows the signed
// copy and its download. Copied from Mkhaya Hub. English only: the English version is the binding one.
import { computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import SignaturePad from '@/Core/Components/SignaturePad.vue'

const props = defineProps<{
  document: { title: string; version: string; effective: string; provider: Record<string, string>; order: { label: string; value: string }[]; sections: any[] }
  due: boolean
  isOwner: boolean
  signed: { uuid: string; name: string; title: string; version: string; at: string } | null
  signer: { name: string; email: string }
}>()

const form = useForm({ signer_name: props.signer.name, signer_title: '', authorised: false, agree: false, signature: null as string | null })
const ready = computed(() => form.signer_name.trim().length >= 3 && form.signer_title.trim().length >= 2 && form.authorised && form.agree && !!form.signature)
function submit() { form.post('/agreement', { preserveScroll: true }) }
function later() { router.post('/agreement/later', {}, { onSuccess: () => router.visit('/') }) }
const anchor = (h: string) => 'sec-' + h.toLowerCase().replace(/[^a-z0-9]+/g, '-')
</script>

<template>
  <div class="ca-wrap pa-4">
    <VCard class="mb-4 overflow-hidden">
      <div class="ca-band" />
      <VCardText class="d-flex flex-wrap align-center gap-4 pt-5">
        <div class="flex-grow-1" style="min-width: 0">
          <div class="text-overline text-primary">Client agreement · version {{ document.version }}</div>
          <h4 class="text-h5 text-sm-h4 font-weight-bold mb-1">{{ document.title }}</h4>
          <div class="text-body-2 text-medium-emphasis">Effective {{ document.effective }} · between {{ document.provider.name ?? 'Mkhaya' }} and {{ document.order[0]?.value }}</div>
        </div>
        <img src="/images/logo_default.png" alt="Mkhaya" class="ca-logo">
      </VCardText>
      <VCardText v-if="signed && !due" class="pt-0">
        <VAlert type="success" variant="tonal" density="comfortable">
          Signed by <strong>{{ signed.name }}</strong> ({{ signed.title }}) on {{ signed.at }} — version {{ signed.version }}.
          <div class="mt-2"><VBtn color="success" variant="flat" size="small" prepend-icon="mdi-download" :href="`/agreement/${signed.uuid}/pdf`">Download signed PDF</VBtn></div>
        </VAlert>
      </VCardText>
      <VCardText v-else-if="due" class="pt-0">
        <VAlert type="info" variant="tonal" density="comfortable">
          Please read the agreement below and sign it at the bottom of the page. It takes about five minutes, and a signed copy is emailed to you.
        </VAlert>
      </VCardText>
    </VCard>

    <VRow>
      <VCol cols="12" md="3" class="d-none d-md-block">
        <VCard class="ca-toc" variant="outlined">
          <VCardText>
            <div class="text-subtitle-2 mb-2">Contents</div>
            <a href="#sec-order" class="ca-toc-link">Schedule 1 — Order details</a>
            <a v-for="s in document.sections" :key="s.heading" :href="`#${anchor(s.heading)}`" class="ca-toc-link" :class="{ 'ca-toc-sch': s.schedule }">{{ s.heading }}</a>
            <a v-if="due" href="#sec-sign" class="ca-toc-link font-weight-bold text-primary">Sign the agreement</a>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="12" md="9">
        <VCard class="mb-4">
          <VCardText class="ca-doc">
            <h3 id="sec-order">Schedule 1 — Order details</h3>
            <div class="ca-order">
              <div v-for="o in document.order" :key="o.label" class="ca-order-row"><div class="ca-order-l">{{ o.label }}</div><div>{{ o.value }}</div></div>
            </div>
            <template v-for="s in document.sections" :key="s.heading">
              <h3 :id="anchor(s.heading)" :class="{ 'ca-schedule': s.schedule }">{{ s.heading }}</h3>
              <p v-for="(b, i) in (s.body ?? [])" :key="i">{{ b }}</p>
              <ul v-if="s.list"><li v-for="(l, i) in s.list" :key="i">{{ l }}</li></ul>
            </template>
          </VCardText>
        </VCard>

        <VCard v-if="due" id="sec-sign" class="mb-6">
          <div class="ca-band" />
          <VCardTitle class="pt-5">Sign the agreement</VCardTitle>
          <VCardText>
            <VRow dense>
              <VCol cols="12" md="6"><VTextField v-model="form.signer_name" label="Your full name" :error-messages="form.errors.signer_name" /></VCol>
              <VCol cols="12" md="6"><VTextField v-model="form.signer_title" label="Your position (for example Owner, Director)" :error-messages="form.errors.signer_title" /></VCol>
            </VRow>
            <div class="text-subtitle-2 mt-2 mb-1">Your signature</div>
            <div class="ca-pad"><SignaturePad v-model="form.signature" hint="Sign here with your finger, a stylus or the mouse" clear-label="Clear" /></div>
            <div v-if="form.errors.signature" class="text-error text-caption mt-1">{{ form.errors.signature }}</div>
            <VCheckbox v-model="form.authorised" hide-details density="compact" class="mt-3" label="I am authorised to sign this agreement for the client." />
            <VCheckbox v-model="form.agree" hide-details density="compact" :label="`I have read and accept the ${document.title}, including its schedules.`" />
            <div v-if="form.errors.authorised || form.errors.agree" class="text-error text-caption">{{ form.errors.authorised || form.errors.agree }}</div>
            <p class="text-caption text-medium-emphasis mt-3 mb-0">
              Signed electronically under the Electronic Communications and Transactions Act. We record your name, position, signature, the time and your IP address, and email a signed copy to {{ signer.email }}.
            </p>
          </VCardText>
          <VCardActions class="px-6 pb-5 flex-wrap gap-2">
            <VBtn variant="text" @click="later">Remind me next time</VBtn>
            <VSpacer />
            <VBtn color="primary" variant="flat" size="large" prepend-icon="mdi-draw" :disabled="!ready" :loading="form.processing" @click="submit">Sign the agreement</VBtn>
          </VCardActions>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<style scoped>
.ca-wrap { max-width: 1240px; margin: 0 auto; }
.ca-band { height: 5px; background: linear-gradient(90deg, #6A0DAD 0 60%, #E4C746 60% 80%, #00CED1 80%); }
.ca-logo { height: 52px; width: auto; }
.ca-toc { position: sticky; top: 80px; }
.ca-toc-link { display: block; font-size: 13px; padding: 3px 0; color: inherit; text-decoration: none; opacity: .8; }
.ca-toc-link:hover { color: #6A0DAD; opacity: 1; }
.ca-toc-sch { font-weight: 600; margin-top: 8px; }
.ca-doc { font-size: 15px; line-height: 1.65; max-width: 78ch; overflow-wrap: anywhere; }
.ca-doc h3 { color: #6A0DAD; font-size: 17px; margin: 22px 0 8px; scroll-margin-top: 90px; }
.ca-doc h3.ca-schedule { font-size: 20px; border-top: 2px solid #00CED1; padding-top: 18px; margin-top: 34px; }
.ca-doc p { margin: 0 0 10px; }
.ca-doc ul { margin: 0 0 10px 20px; }
.ca-doc li { margin-bottom: 6px; }
.ca-order { border: 1px solid rgba(106, 13, 173, .2); border-radius: 10px; overflow: hidden; }
.ca-order-row { display: grid; grid-template-columns: minmax(140px, 34%) 1fr; gap: 12px; padding: 8px 12px; border-top: 1px solid rgba(106, 13, 173, .1); }
.ca-order-row:first-child { border-top: 0; }
.ca-order-l { color: #6A0DAD; font-weight: 600; }
.ca-pad { border: 1px dashed rgba(106, 13, 173, .45); border-radius: 10px; padding: 6px; max-width: 560px; }
@media (max-width: 600px) { .ca-order-row { grid-template-columns: 1fr; gap: 2px; } .ca-logo { height: 40px; } }
</style>
