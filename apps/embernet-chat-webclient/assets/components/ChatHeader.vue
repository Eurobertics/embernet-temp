<script setup>
import EmberCore from './EmberCore.vue'
import { useTheme } from '../composables/UseTheme.js'

const props = defineProps({
  conversationTitle: {
    type: String,
    default: 'EmberNet'
  },
  emberState: {
    type: String,
    default: 'idle'
  },
  username: {
    type: String,
    default: 'bernd'
  }
})

const { theme, toggleTheme } = useTheme()

const emit = defineEmits(['toggle-sidebar'])

async function logout() {
  await fetch('/api/v1/logout', { method: 'POST' })
  window.location.href = '/login'
}
</script>

<template>
  <div class="en-header">
    <button class="en-hamburger" @click="emit('toggle-sidebar')" title="Menü">☰</button>
    <div>
      <div class="en-title">EmberNet</div>
      <div class="en-subtitle">{{ conversationTitle }}</div>
    </div>
    <div class="en-header-right">
      <button class="en-theme-toggle" @click="toggleTheme">
        {{ theme === 'dark' ? '☀️' : '🌙' }}
      </button>
      <EmberCore :state="emberState" />
      <div style="text-align: right;">
          <div class="en-user-label">{{ username }}</div>
          <a href="#" class="en-logout-link" @click.prevent="logout">Logout</a>
      </div>
    </div>
  </div>
</template>
