<script setup lang="ts">
import logo from '@/assets/logo.svg'

/**
 * Banner da marca Bloom: fundo na cor primária sólida.
 * - variant="hero": painel lateral das telas de acesso (convite), com o ícone do logo no centro.
 * - variant="strip": faixa no topo do painel e do portal.
 */
withDefaults(defineProps<{ variant?: 'hero' | 'strip' }>(), { variant: 'strip' })
</script>

<template>
  <div class="relative size-full bg-brand" aria-hidden="true">
    <div v-if="variant === 'hero'" class="absolute inset-0 grid place-items-center">
      <img :src="logo" alt="" class="w-2/5 max-w-72" />
    </div>
  </div>
</template>
