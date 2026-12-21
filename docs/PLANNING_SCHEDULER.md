# EmberNet — Proactive Scheduler Feature

## Context

EmberNet is a Symfony/PHP microservice ecosystem running on Raspberry Pi hardware.
This document describes the complete implementation plan for making "Ember" (the OpenAI-based
master AI) proactively initiate conversations with the user — without waiting for user input. Like Ember would act on own behalf.

**Read this document fully before making any changes.**

---

## Existing Architecture (relevant services)

| Service | Role | Stack |
|---|---|---|
| `embernet-core-api` | Single source of truth, all domain data, MariaDB | Symfony, Doctrine |
| `embernet-hub` | AI layer: proxies OpenAI/Ember, handles SSE streaming, MCP tools | Symfony |
| `embernet-chat-webclient` | Frontend: Vue 3 + Vite + Bootstrap, shows conversations | Vue 3 |

**Existing entities in `embernet-core-api`:**
- `MasterAiConversation` — UUID id, title (nullable), created_at, updated_at, summary, summary_updated_at
- `MasterAiMessage` — UUID id, ManyToOne conversation, AiRole (enum), content, token fields, created_at

**Existing `AiRole` enum values:** (check existing enum, likely `user` / `assistant`)

The Hub's existing SSE controller already:
1. Receives a user message + conversation_id
2. Streams response from OpenAI
3. Saves both the user message and assistant response to Core-API via HTTP

---

## What We Are Building

**Goal:** Ember can proactively initiate conversations on a schedule. Since EmberNet is part of Ember, it should feel like Ember would act by herself as a part of herself.

Two components:
1. **Core-API:** New `EmberScheduledTask` entity + CRUD endpoints + a "due tasks" endpoint
2. **Hub:** Symfony Scheduler that polls for due tasks, calls OpenAI, saves result as a new conversation

**Explicitly NOT in scope for this phase:**
- Push/SSE notifications to online users (Webchat polls on login — sufficient)
- Smart-speaker delivery (future)
- Event-driven triggers from `embernet-ai` (future — this is scheduler-only)
- Mute/quiet-hours rules
- `summary` field usage

---

## Block 1 — Core-API Changes

### 1a. New Entity: `EmberScheduledTask`

File: `src/Entity/EmberScheduledTask.php`
Namespace: `EmberNet\Core\Entity`

Fields:

| Field | Type | Notes |
|---|---|---|
| `id` | UUID (v7) | Same pattern as MasterAiConversation |
| `name` | string(255) | Human-readable, e.g. `"morning_briefing"` |
| `description` | text, nullable | Optional explanation for Ember/user |
| `cron_expression` | string(100) | Standard cron, e.g. `"0 7 * * *"` |
| `execute_prompt` | text | The full task description sent to Ember. Written in natural language. Ember decides autonomously whether to use MCP tools or not. Examples: `"Hole die aktuellen Kellerdaten und teile sie mit."` / `"Bernd wollte heute einkaufen gehen."` |
| `conversation_title_prefix` | string(255), nullable | e.g. `"[Ember] Morgen-Briefing"` — used as conversation title |
| `is_active` | boolean, default true | |
| `last_run_at` | DateTimeImmutable, nullable | |
| `next_run_at` | DateTimeImmutable, nullable | Hub updates this after each run |
| `created_at` | DateTimeImmutable | Set in constructor |
| `updated_at` | DateTimeImmutable | Updated on changes |

Use same UUID pattern as `MasterAiConversation` (manual Uuid::v7() in constructor, no GeneratedValue).

Create matching `EmberScheduledTaskRepository`.

### 1b. New API Endpoints (Core-API)

All endpoints follow existing Core-API conventions (check existing controllers for response format).

**CRUD for tasks (used by MCP tools later):**
```
GET    /api/scheduled-tasks              # list all, support ?active=true filter
GET    /api/scheduled-tasks/{id}         # single task
POST   /api/scheduled-tasks              # create
PUT    /api/scheduled-tasks/{id}         # full update
PATCH  /api/scheduled-tasks/{id}         # partial update (e.g. toggle is_active)
DELETE /api/scheduled-tasks/{id}         # delete
```

**Special endpoint for Hub scheduler:**
```
GET    /api/scheduled-tasks/due          # returns all active tasks where next_run_at <= now()
                                         # OR (next_run_at IS NULL AND last_run_at IS NULL)
```

**Existing conversation endpoint — check if a POST /api/conversations already exists.**
The Hub needs to be able to create a new conversation with a preset title via Core-API.
If not present, add:
```
POST   /api/conversations                # create conversation, body: {title: string}
                                         # returns the new conversation with id
```

### 1c. MasterAiConversation — title behaviour

No schema change needed. The convention is:
- User-initiated conversations: `title = null` (or UUID string set by webchat)
- Ember-initiated conversations: `title` set immediately, format: `"[Ember] {task.conversation_title_prefix} — {short description}"`

The `[Ember]` prefix is the webchat's signal to display these differently (badge, highlight, etc).

### 1d. Migration

Generate migration after entity creation:
```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

Write tests following the existing three-layer pyramid (Unit / Integration / Flow).
Check `CLAUDE.md` in the repo for project-specific conventions.

---

## Block 2 — Hub Changes

### 2a. Symfony Scheduler Component

The Hub gets a new scheduled message that runs every minute to check for due tasks.

**New files:**
- `src/Scheduler/ProactiveScheduler.php` — implements `ScheduleProviderInterface`, defines a recurring 1-minute trigger
- `src/MessageHandler/ProactiveTaskHandler.php` — the actual handler called by the scheduler

**Flow inside `ProactiveTaskHandler`:**

```
1. GET {CORE_API_URL}/api/scheduled-tasks/due
2. For each due task:
   a. Create new conversation via POST {CORE_API_URL}/api/conversations
      title = "[Ember] {task.conversation_title_prefix}"  (or task.name as fallback)
   b. Call OpenAI (reuse existing OpenAI client service in Hub)
      — system prompt: existing Ember system prompt PLUS the proactive pre-prompt (see 2b)
      — user message: task.execute_prompt
      — Ember decides autonomously whether to call MCP tools or not
   c. Save Ember's final response as MasterAiMessage (role=assistant) via Core-API
      Do NOT save the execute_prompt as a user message — conversation starts with Ember's response
   d. PATCH {CORE_API_URL}/api/scheduled-tasks/{id}
      body: {last_run_at: now, next_run_at: calculated from cron_expression}
3. Done — no SSE, no push
```

**Note on saving the trigger message:**
Do NOT save `execute_prompt` as a user message in the conversation. The conversation
should start with Ember's response directly. This way the Webchat shows only Ember's
proactive message — not the internal scheduler prompt which would confuse the user.

### 2b. Proactive Pre-Prompt (system prompt addition)

Because OpenAI/Ember is stateless, she has no inherent awareness of whether she is responding
to a user or acting autonomously. Without context, she would phrase her response reactively
("Du hast nach den Sensordaten gefragt...") instead of proactively ("Ich habe die aktuellen
Sensordaten für dich zusammengestellt...").

To fix this, prepend the following to the existing Ember system prompt for all scheduler-triggered calls:

```
Du handelst gerade eigenständig aufgrund eines automatischen Zeitplans — nicht als Reaktion
auf eine Benutzereingabe. Bernd hat diesen Task zuvor eingerichtet, ist aber gerade nicht
anwesend. Formuliere deine Nachricht so, als würdest du proaktiv auf ihn zukommen:
selbstständig, direkt, und als hättest du die Initiative ergriffen.
```

This single addition changes the entire tone: Ember acts as an agent, not a responder.
The execute_prompt is then passed as the user message to complete the OpenAI call.

### 2c. Environment Variables (Hub)

Ensure these exist in Hub's `.env`:
```
CORE_API_URL=http://embernet-core-api/api   # internal Docker network URL
```

---

## Block 3 — MCP Tools (Hub)

These tools allow Ember to manage her own scheduled tasks during a chat conversation.
Add to the existing MCP tool definitions in the Hub.

**Tools to add:**

```
create_scheduled_task
  params: name, description?, cron_expression, execute_prompt,
          conversation_title_prefix?, is_active?
  action: POST /api/scheduled-tasks on Core-API

list_scheduled_tasks
  params: active? (boolean filter)
  action: GET /api/scheduled-tasks?active={active}

update_scheduled_task
  params: id, + any updatable fields (all optional)
  action: PATCH /api/scheduled-tasks/{id}

delete_scheduled_task
  params: id
  action: DELETE /api/scheduled-tasks/{id}
```

Ember uses these tools when the user says things like:
- "Erinnere mich morgen früh um 7 ans Autowaschen" → create_scheduled_task
- "Welche Erinnerungen hast du für mich?" → list_scheduled_tasks
- "Lösch die Morgen-Briefing Erinnerung" → delete_scheduled_task

---

## Implementation Order

1. `embernet-core-api`: Entity + Repository + Migration + Endpoints + Tests
2. `embernet-hub`: Scheduler + Handler + Context Fetchers
3. `embernet-hub`: MCP Tools for task management

Do Block 1 completely (including tests passing) before starting Block 2.

---

## Conventions & Constraints

- Check `CLAUDE.md` in each repo for project-specific rules before writing any code
- Follow existing code style exactly — don't introduce new patterns without reason
- UUID v7 for all new entities (see MasterAiConversation constructor pattern)
- All new endpoints must be covered by tests (check existing test structure for pattern)
- Do NOT modify existing entities or endpoints unless explicitly needed for compatibility
- Do NOT introduce new Composer dependencies without flagging it first
  - Exception: `dragonmantank/cron-expression` for cron parsing in Hub (standard, safe)
- Keep controllers thin — business logic in Services
- When in doubt about a convention: check existing similar code first, then ask

---

## Open Questions / Decisions Already Made

| Topic | Decision |
|---|---|
| Separate notification table? | No — proactive messages ARE conversations (MasterAiConversation) |
| Push/SSE for proactive messages? | No — Webchat loads all conversations on login |
| Who initiates? | Hub Scheduler only (Phase 1) — event-driven triggers are Phase 2 |
| Ember-initiated conversation marker | `[Ember]` prefix in title field — no schema change |
| Save internal trigger prompt as user message? | No — conversation starts with Ember's response |
| Context fetcher / prompt template? | Removed — replaced by single `execute_prompt` field; Ember decides autonomously via MCP |
| Proactive tone for Ember? | Yes — prepend proactive pre-prompt to system prompt for all scheduler calls so Ember acts as agent, not responder |
| Cron library | `dragonmantank/cron-expression` |
