<script setup>
import { ref, watch } from 'vue'
import ChatHeader from './ChatHeader.vue'
import MessageList from './MessageList.vue'
import MessageInput from './MessageInput.vue'

const props = defineProps({
  conversation: { type: Object, default: null }
})
const emit = defineEmits(
  ['toggle-sidebar']
)

const emberState = ref('idle')
const messages = ref([])
const isStreaming = ref(false)

watch(() => props.conversation, async (conv) => {
  messages.value = []
  if (!conv) return
  const response = await fetch(`/api/v1/conversations/${conv.id}/messages?limit=1000`)
  const data = await response.json()
  if (data.status === 'ok') {
    messages.value = data.data.messages
    console.log(messages.value)
  }
})

async function sendMessage(text) {
  if (isStreaming.value) return

  // User Message sofort anzeigen
  messages.value.push({
    id: 'temp-user',
    role: 'user',
    content: text,
    createdAt: new Date().toISOString(),
    inputTokens: 0,
    outputTokens: 0,
    totalTokens: 0,
    cachedTokens: 0,
    reasoningTokens: 0
  })

  // Leere Ember Message als Platzhalter
  messages.value.push({ id: 'temp-assistant', role: 'assistant', content: '', createdAt: new Date().toISOString() })
  const assistantIndex = messages.value.length - 1

  emberState.value = 'thinking'
  isStreaming.value = true

  const response = await fetch('/api/v1/chat', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      conversation_id: props.conversation.id,
      message: text
    })
  })

  const reader = response.body.getReader()
  const decoder = new TextDecoder()
  let buffer = ''

  emberState.value = 'responding'

  while (true) {
    const { done, value } = await reader.read()
    if (done) break

    buffer += decoder.decode(value, { stream: true })
    const lines = buffer.split('\n')
    buffer = lines.pop()

    let currentEvent = ''
    for (const line of lines) {
      if (line.startsWith('event:')) {
        currentEvent = line.replace('event:', '').trim()
      } else if (line.startsWith('data:')) {
        const data = JSON.parse(line.replace('data:', '').trim())

        if (currentEvent === 'token') {
            messages.value[assistantIndex].content += data.token
        }

        if (currentEvent === 'done') {
          if (data.usage) {
            messages.value[assistantIndex].inputTokens     = data.usage.input_tokens
            messages.value[assistantIndex].outputTokens    = data.usage.output_tokens
            messages.value[assistantIndex].totalTokens     = data.usage.total_tokens
            messages.value[assistantIndex].cachedTokens    = data.usage.cached_tokens
            messages.value[assistantIndex].reasoningTokens = data.usage.reasoning_tokens
          }
          emberState.value = 'idle'
          isStreaming.value = false
        }
      }
    }
  }
}
</script>

<template>
  <div class="d-flex flex-column flex-grow-1 overflow-hidden">
    <ChatHeader
      :ember-state="emberState"
      :conversation-title="conversation?.title ?? 'EmberNet'"
      @toggle-sidebar="emit('toggle-sidebar')"
    />
    <MessageList :messages="messages" />
    <MessageInput :disabled="!conversation || isStreaming" @send="sendMessage" />
  </div>
</template>
