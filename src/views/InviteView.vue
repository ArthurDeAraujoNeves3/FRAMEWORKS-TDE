<script setup lang="ts">
import { PhSpinnerGap } from '@phosphor-icons/vue'
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'
import { startSession } from '@/lib/session'
import { toast } from '@/lib/toast'
import type { User } from '@/types'

const route = useRoute()
const router = useRouter()
const token = String(route.params.token)

const invite = ref<{ name: string; email: string } | null>(null)
const status = ref<'loading' | 'ready' | 'invalid'>('loading')
const form = reactive({ password: '', password_confirmation: '' })
const errors = ref<Record<string, string>>({})
const saving = ref(false)

onMounted(async () => {
  try {
    const { data } = await api.get<{ data: { name: string; email: string } }>(`/invites/${token}`)
    invite.value = data.data
    status.value = 'ready'
  } catch {
    status.value = 'invalid'
  }
})

async function submit() {
  errors.value = {}
  if (form.password !== form.password_confirmation) {
    errors.value = { password_confirmation: 'As senhas não conferem.' }
    return
  }
  saving.value = true
  try {
    const { data } = await api.post<{ token: string; user: User }>(`/invites/${token}`, form)
    startSession(data.token, data.user)
    toast.success('Acesso ativado. Bem-vindo(a)!')
    router.push('/inicio')
  } catch (error) {
    errors.value = fieldErrors(error)
    if (!Object.keys(errors.value).length) toast.error(errorMessage(error))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AuthLayout
    :title="status === 'invalid' ? 'Convite inválido' : 'Criar sua senha'"
    :subtitle="
      status === 'ready'
        ? `Olá, ${invite?.name}! Defina uma senha para acessar o painel com ${invite?.email}.`
        : undefined
    "
  >
    <div v-if="status === 'loading'" class="grid place-items-center py-10 text-muted">
      <PhSpinnerGap :size="22" class="animate-spin" />
    </div>

    <div v-else-if="status === 'invalid'" class="flex flex-col gap-4 text-[13px] text-muted">
      <p>Este convite expirou ou já foi usado. Peça à coordenação geral para reenviar o convite.</p>
      <RouterLink to="/inicio" class="text-secondary hover:underline">Ir para o painel</RouterLink>
    </div>

    <form v-else class="flex flex-col gap-4" novalidate @submit.prevent="submit">
      <AppInput
        v-model="form.password"
        label="Nova senha"
        type="password"
        autocomplete="new-password"
        placeholder="Mínimo de 8 caracteres"
        hint="Use letras e números."
        required
        :error="errors.password"
      />
      <AppInput
        v-model="form.password_confirmation"
        label="Confirmar senha"
        type="password"
        autocomplete="new-password"
        placeholder="Repita a senha"
        required
        :error="errors.password_confirmation"
      />
      <AppButton type="submit" block :loading="saving">Ativar meu acesso</AppButton>
    </form>
  </AuthLayout>
</template>
