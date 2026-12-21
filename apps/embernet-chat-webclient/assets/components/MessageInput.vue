<script setup>
import { ref, nextTick } from 'vue'

const props = defineProps({
  disabled: { type: Boolean, default: false }
})

const emit = defineEmits(['send'])
const input = ref('')
const textarea = ref(null)

function send() {
  if (!input.value.trim() || props.disabled) return
  emit('send', input.value.trim())
  input.value = ''
  nextTick(() => resize())
}

function handleKeydown(event) {
  if (event.key === 'Enter' && !event.shiftKey) {
    event.preventDefault()
    send()
  }
  // Strg+Enter → Zeilenumbruch, nichts tun (default behavior)
}

function resize() {
  const el = textarea.value
  if (!el) return
  el.style.height = 'auto'
  el.style.height = Math.min(el.scrollHeight, 160) + 'px'
}
</script>

<template>
  <div class="en-input-area">
    <textarea
      ref="textarea"
      class="en-input"
      placeholder="Nachricht an Ember..."
      :disabled="disabled"
      v-model="input"
      rows="1"
      @keydown="handleKeydown"
      @input="resize"
    />
    <button class="en-send" :disabled="disabled" :style="disabled ? 'opacity: 0.4' : ''" @click="send">
      <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
        <path d="M2 8L14 2L10 8L14 14L2 8Z" fill="var(--en-send-icon)" />
      </svg>
    </button>
  </div>
</template>
