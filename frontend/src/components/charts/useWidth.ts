import { onBeforeUnmount, onMounted, ref, type Ref } from 'vue'

/** Largura atual de um elemento (os gráficos em SVG se redesenham ao redimensionar). */
export function useWidth(el: Ref<HTMLElement | null>, fallback = 600) {
  const width = ref(fallback)
  let observer: ResizeObserver | null = null

  onMounted(() => {
    if (!el.value) return
    width.value = el.value.clientWidth || fallback
    observer = new ResizeObserver(([entry]) => {
      if (entry) width.value = Math.max(entry.contentRect.width, 200)
    })
    observer.observe(el.value)
  })

  onBeforeUnmount(() => observer?.disconnect())

  return width
}
