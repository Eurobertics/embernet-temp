<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useTheme } from './composables/UseTheme.js'
import ConversationSidebar from './components/ConversationSidebar.vue'
import ChatWindow from './components/ChatWindow.vue'

const { theme } = useTheme()
const activeConversation = ref(null)
const sidebarOpen = ref(window.innerWidth > 640)

function toggleSidebar() {
    sidebarOpen.value = !sidebarOpen.value
}

function handleConversationSelected(conv) {
  activeConversation.value = conv
  if (window.innerWidth <= 640) {
    sidebarOpen.value = false
  }
}

function handleResize() {
  if (window.innerWidth > 640) sidebarOpen.value = true
}

onMounted(() => window.addEventListener('resize', handleResize))
onUnmounted(() => window.removeEventListener('resize', handleResize))
</script>

<template>
  <div class="en-app">
    <ConversationSidebar
      :class="{ collapsed: !sidebarOpen }"
      @conversation-selected="handleConversationSelected"
    />
    <div class="d-flex flex-column flex-grow-1 overflow-hidden">
      <ChatWindow
        :conversation="activeConversation"
        @toggle-sidebar="toggleSidebar"
      />
    </div>
  </div>
</template>
