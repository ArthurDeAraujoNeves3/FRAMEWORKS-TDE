<script setup lang="ts">
import BrandLogo from '@/components/BrandLogo.vue'
</script>

<template>
  <div class="grid min-h-dvh place-items-center bg-surface px-6">
    <div class="text-center">
      <div class="flex justify-center"><BrandLogo /></div>
      <p class="mt-10 font-display text-5xl font-bold text-secondary">404</p>
      <h1 class="mt-2 text-lg font-semibold">Página não encontrada</h1>
      <p class="mt-1 text-[13px] text-muted">O endereço pode estar incorreto ou o link pode ter expirado.</p>
      <RouterLink
        to="/"
        class="mt-6 inline-flex h-10 items-center rounded-full bg-brand px-5 text-sm text-secondary hover:bg-brand-dark"
      >
        Voltar ao início
      </RouterLink>
    </div>
  </div>
</template>
