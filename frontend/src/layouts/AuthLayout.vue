<script setup lang="ts">
import BrandLogo from '@/components/BrandLogo.vue'
import BrandBanner from '@/components/BrandBanner.vue'

defineProps<{ title: string; subtitle?: string }>()
</script>

<template>
  <div class="flex min-h-dvh bg-white">
    <div class="relative hidden flex-1 overflow-hidden lg:block">
      <BrandBanner variant="hero" class="absolute inset-0" />
    </div>
    <div class="flex w-full flex-col justify-center px-6 py-10 sm:px-10 lg:w-[420px] lg:shrink-0 xl:w-[480px]">
      <div class="mx-auto w-full max-w-sm">
        <div class="flex justify-center"><BrandLogo /></div>
        <h1 class="mt-8 text-xl font-semibold">{{ title }}</h1>
        <p v-if="subtitle" class="mt-1 text-[13px] text-muted">{{ subtitle }}</p>
        <div class="mt-6">
          <slot />
        </div>
      </div>
    </div>
  </div>
</template>
