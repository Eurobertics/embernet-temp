<script setup>
import { computed, ref, watch, nextTick } from 'vue'
import { useFormatter } from '../composables/useFormatter.js'
import { marked } from 'marked'

const props = defineProps({
  messages: {
    type: Array,
    default: () => []
  }
})
const container = ref(null)

const { formatDate } = useFormatter()

const visibleMessages = computed(() =>
  props.messages.filter(m => m.role !== 'tool_call' && m.role !== 'tool_result')
)

watch(() => props.messages, async () => {
    await nextTick()
    if (container.value) {
        container.value.scrollTop = container.value.scrollHeight
    }
}, { deep: true })
</script>

<template>
  <div class="en-messages" ref="container">
    <p
      v-if="visibleMessages.length === 0"
      style="color: var(--en-text-faint); text-align: center; font-size: 13px;"
    >
      Wähle ein Gespräch oder starte ein neues.
    </p>
    <div
      v-for="message in visibleMessages"
      :key="message.id"
      class="en-msg"
      :class="message.role === 'user' ? 'user' : ''"
    >
      <div class="en-avatar" :class="message.role === 'user' ? 'user' : 'ember'">
        {{ message.role === 'user' ? 'B' : 'E' }}
      </div>
      <div class="en-bubble" :class="message.role === 'user' ? 'user' : 'ember'"
          v-html="message.role === 'assistant' ? marked(message.content) : message.content.replace(/\n/g, '<br>')">
      </div>
      <div v-if="message.role === 'assistant' && message.totalTokens" class="en-token-bar">
        ↑ <span>{{ message.inputTokens }}</span>
        ↓ <span>{{ message.outputTokens }}</span>
        ∑ <span>{{ message.totalTokens }}</span>
        <template v-if="message.cachedTokens > 0">
          cache: <span>{{ message.cachedTokens }}</span>
        </template>
        <template v-if="message.reasoningTokens > 0">
          reasoning: <span>{{ message.reasoningTokens }}</span>
        </template>
      </div>
      <div style="font-size: 10px; color: var(--en-text-faint); margin-top: 4px;">
        {{ formatDate(message.createdAt) }}
      </div>
    </div>
  </div>
</template>
