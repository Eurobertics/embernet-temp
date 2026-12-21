<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useFormatter } from '../composables/useFormatter.js'

const { formatDate } = useFormatter()

const conversations = ref([])
const totalConversationCount = ref(0)
const activeConversationId = ref(null)
const emit = defineEmits(['conversation-selected'])
const editingId = ref(null)
const editingTitle = ref('')
let pollInterval = null

function startEdit(conv, event) {
    event.stopPropagation()
    editingId.value = conv.id
    editingTitle.value = conv.title
}

async function saveTitle(conv) {
    if (!editingTitle.value.trim()) {
        editingId.value = null
        return
    }
    await fetch(`/api/v1/conversations/${conv.id}/title`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title: editingTitle.value.trim() })
    })
    conv.title = editingTitle.value.trim()
    editingId.value = null
}

function cancelEdit() {
    editingId.value = null
}

async function loadConversations() {
    const response = await fetch('/api/v1/conversations')
    const data = await response.json()
    if (data.status === 'ok') {
        conversations.value = data.data.conversations.map(conv => ({
            id: conv.id,
            title: conv.title ?? conv.id,
            createdAt: conv.createdAt
        }))
    }
}

async function loadStats() {
    const response = await fetch('/api/v1/stats')
    const data = await response.json()
    if (data.status === 'ok') {
        return data.data.conversations.count
    }
    return null
}

async function poll() {
    const count = await loadStats()
    if (count === null) return

    if (count !== totalConversationCount.value) {
        await loadConversations()
    }

    totalConversationCount.value = count
}

onMounted(async () => {
    await loadConversations()
    const count = await loadStats()
    if (count !== null) {
        totalConversationCount.value = count
    }
    pollInterval = setInterval(poll, 60000)
})

onUnmounted(() => {
    clearInterval(pollInterval)
})

async function createConversation() {
    const response = await fetch('/api/v1/conversations/create', {
        method: 'POST'
    })
    const data = await response.json();

    if (data.status === 'ok') {
        const newConv = {
            id: data.data.conversation_id,
            title: data.data.conversation_id,
            createdAt: new Date().toISOString()
        }
        conversations.value.unshift(newConv)
        totalConversationCount.value++
        selectConversation(newConv)
    }
}

async function deleteConversation(conv, event) {
    event.stopPropagation()
    if (!confirm(`Gespräch löschen?`)) return

    const response = await fetch(`/api/v1/conversations/${conv.id}`, {
        method: 'DELETE'
    })
    const data = await response.json()
    if (data.status === 'ok') {
        conversations.value = conversations.value.filter(c => c.id !== conv.id)
        totalConversationCount.value--
        if (activeConversationId.value === conv.id) {
            activeConversationId.value = null
            emit('conversation-selected', null)
        }
    }
}

function selectConversation(conv) {
    activeConversationId.value = conv.id
    emit('conversation-selected', conv);
}
</script>

<template>
  <div class="en-sidebar">
    <button class="en-conv-btn" @click="createConversation">+ Neues Gespräch</button>
    <div class="en-conv-label">Gespräche</div>
    <div class="en-conv-item" v-if="conversations.length === 0" style="color: var(--en-text-faint); cursor: default;">
        Keine Gespräche
    </div>
    <div
        v-for="conv in conversations"
        :key="conv.id"
        class="en-conv-item"
        :class="{ active: conv.id === activeConversationId }"
        @click="selectConversation(conv)"
    >
        <template v-if="editingId === conv.id">
            <input
                class="en-conv-title-input"
                v-model="editingTitle"
                @keydown.enter="saveTitle(conv)"
                @keydown.escape="cancelEdit"
                @blur="cancelEdit"
                @click.stop
                autofocus
            />
        </template>
        <template v-else>
            <span class="en-conv-item-title">{{ conv.title }}</span>
            <div class="en-conv-item-date">{{ formatDate(conv.createdAt) }}</div>
            <div class="en-conv-actions">
                <button class="en-conv-edit" @click="startEdit(conv, $event)" title="Umbenennen">✎</button>
                <button class="en-conv-delete" @click="deleteConversation(conv, $event)" title="Löschen">
                    <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14H6L5 6"/>
                        <path d="M10 11v6M14 11v6"/>
                        <path d="M9 6V4h6v2"/>
                    </svg>
                </button>
            </div>
        </template>
    </div>
  </div>
</template>
