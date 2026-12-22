<script setup lang="ts">
// Platform admin: every client's contract term and client-agreement signature.
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'

const props = withDefaults(defineProps<{ companies: any[]; version: string; effective: string; terms: Record<string, string>; provider?: any; base?: string }>(), { base: '/platform/agreements' })

// Mkhaya's own legal details — the provider in every agreement. Copied from Mkhaya Hub.
const providerOpen = ref(false)
const providerForm = useForm({ legal_name: props.provider?.legal_name ?? '', trading_name: props.provider?.trading_name ?? '', registration_number: props.provider?.registration_number ?? '',
  vat_number: props.provider?.vat_number ?? '', address: props.provider?.address ?? '', email: props.provider?.email ?? '', phone: props.provider?.phone ?? '',
  website: props.provider?.website ?? '', information_officer: props.provider?.information_officer ?? '', information_officer_email: props.provider?.information_officer_email ?? '' })
function saveProvider() { providerForm.put(`${props.base}/provider`, { preserveScroll: true, onSuccess: () => { providerOpen.value = false } }) }

const stateInfo: Record<string, { label: string; color: string }> = {
  signed: { label: 'Signed', color: 'success' },
  waiting: { label: 'Waiting for owner', color: 'warning' },
  trial: { label: 'On trial — asked when active', color: 'info' },
  old_version: { label: 'Signed an older version', color: 'info' },
  not_asked: { label: 'Not asked', color: 'secondary' },
}
const filter = ref<string | null>(null)
const q = ref('')
const rows = computed(() => props.companies.filter(c => (!filter.value || c.state === filter.value)
  && (!q.value || `${c.name} ${c.owner?.name ?? ''} ${c.owner?.email ?? ''}`.toLowerCase().includes(q.value.toLowerCase()))))
const counts = computed(() => props.companies.reduce((a: Record<string, number>, c) => { a[c.state] = (a[c.state] ?? 0) + 1; return a }, {}))
const termItems = Object.entries(props.terms).map(([value, title]) => ({ value, title }))

const editing = ref<any>(null)
const editForm = useForm({ contract_term: 'month_to_month', contract_starts_on: '' as string | null, agreement_required: true, owner_email: '' })
function openEdit(c: any) {
  editing.value = c
  editForm.contract_term = c.term; editForm.contract_starts_on = c.starts_on; editForm.agreement_required = c.required; editForm.owner_email = c.owner?.email ?? ''
}
function saveEdit() { editForm.put(`${props.base}/${editing.value.id}`, { preserveScroll: true, onSuccess: () => { editing.value = null } }) }
function ask(c: any) { router.put(`${props.base}/${c.id}`, { contract_term: c.term, contract_starts_on: c.starts_on, agreement_required: true }, { preserveScroll: true }) }
const confirmAll = ref(false)
function askAll() { router.post(`${props.base}/require-all`, {}, { preserveScroll: true, onFinish: () => { confirmAll.value = false } }) }
const headers = [{ title: 'Client', key: 'name' }, { title: 'Owner (signs)', key: 'owner', sortable: false }, { title: 'Term', key: 'term' },
  { title: 'Agreement', key: 'state' }, { title: 'Signed', key: 'signed', sortable: false }, { title: '', key: 'actions', sortable: false, align: 'end' as const }]
</script>

<template>
  <div class="pa-4">
    <div class="d-flex flex-wrap align-center justify-space-between gap-3 mb-4">
      <div>
        <div class="text-overline text-medium-emphasis">Platform</div>
        <h2 class="text-h5 mb-0">Client agreements</h2>
        <div class="text-caption text-medium-emphasis">Current version {{ version }} (effective {{ effective }}). Each client's owner is asked at every sign-in until they sign.</div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <VBtn variant="tonal" prepend-icon="mdi-card-account-details-outline" @click="providerOpen = true">Provider details</VBtn>
        <VBtn color="primary" prepend-icon="mdi-send" @click="confirmAll = true">Ask everyone who hasn't signed</VBtn>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-3 mb-4">
      <VCard v-for="(info, key) in stateInfo" :key="key" class="ca-stat" :class="{ 'ca-stat-on': filter === key }" variant="outlined" @click="filter = filter === key ? null : key">
        <VCardText class="py-3">
          <div class="text-h5 font-weight-bold">{{ counts[key] ?? 0 }}</div>
          <VChip size="x-small" label :color="info.color">{{ info.label }}</VChip>
        </VCardText>
      </VCard>
    </div>

    <VCard>
      <VCardText class="pb-0"><VTextField v-model="q" placeholder="Search client or owner" prepend-inner-icon="mdi-magnify" density="compact" hide-details style="max-width: 320px" /></VCardText>
      <VDataTable :headers="headers" :items="rows" :items-per-page="50" density="comfortable">
        <template #item.name="{ item }"><div class="font-weight-medium">{{ item.name }}</div><div class="text-caption text-medium-emphasis">{{ item.status }}<span v-if="item.is_demo"> · demo</span></div></template>
        <template #item.owner="{ item }"><template v-if="item.owner"><div>{{ item.owner.name }}</div><div class="text-caption text-medium-emphasis">{{ item.owner.email }}</div></template><span v-else class="text-error text-caption">No owner set</span></template>
        <template #item.term="{ item }"><div>{{ terms[item.term] ?? item.term }}</div><div v-if="item.starts_on" class="text-caption text-medium-emphasis">from {{ item.starts_on }}</div></template>
        <template #item.state="{ item }"><VChip size="small" label :color="stateInfo[item.state].color">{{ stateInfo[item.state].label }}</VChip></template>
        <template #item.signed="{ item }">
          <template v-if="item.signed"><div>{{ item.signed.name }} <span class="text-medium-emphasis">· {{ item.signed.title }}</span></div>
            <div class="text-caption text-medium-emphasis">{{ item.signed.at }} · v{{ item.signed.version }} · IP {{ item.signed.ip }}</div></template>
          <span v-else class="text-medium-emphasis">—</span>
        </template>
        <template #item.actions="{ item }">
          <VBtn v-if="item.signed" size="small" variant="text" color="success" prepend-icon="mdi-download" :href="`/agreement/${item.signed.uuid}/pdf`">PDF</VBtn>
          <VBtn v-if="item.state === 'not_asked' || item.state === 'old_version'" size="small" variant="text" color="primary" @click="ask(item)">Ask to sign</VBtn>
          <VBtn size="small" variant="text" icon="mdi-pencil" title="Term and settings" @click="openEdit(item)" />
          <VBtn size="small" variant="text" icon="mdi-eye" title="Preview their agreement" :href="`${base}/${item.id}/preview`" target="_blank" />
        </template>
        <template #no-data><div class="py-6 text-medium-emphasis">No clients match.</div></template>
      </VDataTable>
    </VCard>

    <VDialog :model-value="!!editing" max-width="460" @update:model-value="(v: boolean) => { if (!v) editing = null }">
      <VCard v-if="editing" :title="editing.name" subtitle="Contract term and client agreement">
        <VCardText>
          <VSelect v-model="editForm.contract_term" :items="termItems" label="Contract term" class="mb-3" :error-messages="editForm.errors.contract_term" />
          <VTextField v-model="editForm.contract_starts_on" type="date" label="Contract starts" class="mb-3" :error-messages="editForm.errors.contract_starts_on" />
          <VTextField v-model="editForm.owner_email" label="Owner's email (signs for the client)" class="mb-3" :error-messages="editForm.errors.owner_email" hint="Must be a user of this client." persistent-hint />
          <VSwitch v-model="editForm.agreement_required" color="primary" hide-details label="Owner must sign the client agreement" />
          <p class="text-caption text-medium-emphasis mt-2 mb-0">The term and start date appear in Schedule 1 of the agreement the owner signs. An agreement already signed keeps the details it was signed with.</p>
        </VCardText>
        <VCardActions><VSpacer /><VBtn variant="text" @click="editing = null">Cancel</VBtn><VBtn color="primary" variant="flat" :loading="editForm.processing" @click="saveEdit">Save</VBtn></VCardActions>
      </VCard>
    </VDialog>

    <VDialog v-model="providerOpen" max-width="640">
      <VCard title="Provider details" subtitle="Who the client signs with. Used in new agreements; signed ones keep what was signed.">
        <VCardText>
          <VRow dense>
            <VCol cols="12" md="6"><VTextField v-model="providerForm.legal_name" label="Legal name" :error-messages="providerForm.errors.legal_name" /></VCol>
            <VCol cols="12" md="6"><VTextField v-model="providerForm.trading_name" label="Trading as (product)" /></VCol>
            <VCol cols="12" sm="6"><VTextField v-model="providerForm.registration_number" label="Company registration number" /></VCol>
            <VCol cols="12" sm="6"><VTextField v-model="providerForm.vat_number" label="VAT number" /></VCol>
            <VCol cols="12"><VTextField v-model="providerForm.address" label="Physical address (domicilium)" /></VCol>
            <VCol cols="12" md="6"><VTextField v-model="providerForm.email" label="Email for notices" :error-messages="providerForm.errors.email" /></VCol>
            <VCol cols="12" md="6"><VTextField v-model="providerForm.phone" label="Telephone" /></VCol>
            <VCol cols="12"><VTextField v-model="providerForm.website" label="Website" placeholder="https://" :error-messages="providerForm.errors.website" /></VCol>
            <VCol cols="12" md="6"><VTextField v-model="providerForm.information_officer" label="Information officer (POPIA)" /></VCol>
            <VCol cols="12" md="6"><VTextField v-model="providerForm.information_officer_email" label="Information officer email" :error-messages="providerForm.errors.information_officer_email" /></VCol>
          </VRow>
        </VCardText>
        <VCardActions><VSpacer /><VBtn variant="text" @click="providerOpen = false">Cancel</VBtn><VBtn color="primary" variant="flat" :loading="providerForm.processing" @click="saveProvider">Save</VBtn></VCardActions>
      </VCard>
    </VDialog>

    <VDialog v-model="confirmAll" max-width="440">
      <VCard title="Ask every client to sign?">
        <VCardText>Every active client that has not signed version {{ version }} will be asked: their owner sees the agreement at their next sign-in, and at every sign-in after that until it is signed. Clients on trial are asked once their account becomes active.</VCardText>
        <VCardActions><VSpacer /><VBtn variant="text" @click="confirmAll = false">Cancel</VBtn><VBtn color="primary" variant="flat" @click="askAll">Ask them</VBtn></VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.ca-stat { min-width: 160px; cursor: pointer; }
.ca-stat-on { border-color: #6A0DAD !important; box-shadow: 0 0 0 1px #6A0DAD; }
</style>
