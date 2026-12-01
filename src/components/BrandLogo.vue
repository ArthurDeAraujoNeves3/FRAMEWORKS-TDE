<script setup lang="ts">
import logo from '@/assets/logo.svg'

/**
 * Logo do Bloom: ícone + nome em texto.
 * - tone="dark": nome escuro, para fundos claros.
 * - tone="light": nome branco, para a barra lateral escura.
 */
withDefaults(defineProps<{ size?: 'sm' | 'md'; tone?: 'dark' | 'light' }>(), { size: 'md', tone: 'dark' })
</script>

<template>
  <div class="inline-flex items-center gap-2.5">
    <img :src="logo" alt="" :class="size === 'sm' ? 'size-8 sm:size-10' : 'size-11'" />
    <p
      class="font-display leading-none font-extrabold tracking-tight"
      :class="[size === 'sm' ? 'text-2xl sm:text-3xl' : 'text-3xl', tone === 'light' ? 'text-white' : 'text-secondary']"
    >
      Bloom
    </p>
  </div>
</template>
