# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

EmberNet Core API is a **PHP 8.4 / Symfony 8.0** REST API for managing IoT sensors. It periodically fetches data from remote sensor endpoints, stores raw readings as `RawSensorData` and processed values as `SensorDataPoint`, and sends confirmation back to sensors. An external AI system analyses the collected data points and posts results back via the REST API.

## Development Status

- 145 tests (3 layers) — all passing
- 14 REST API controllers implemented — see REST API section below
- Async fetch pipeline fully operational including AI analysis state tracking
- MasterAI conversation system fully implemented (conversations + messages, delete, title/summary update)
- Stub controllers still pending full implementation: `GetSensorDataPointsController`, `GetSensorStatisticsController`, `GetAnalysedHistoryController`

## Coding Conventions

- PHP 8.4 features preferred (enums, readonly, match expressions)
- Dependency injection via constructor, no service locator pattern
- Custom exceptions in `src/Exception/` for detailed error analysis later as a separate system
- UUID v7 for all primary keys (binary storage)
- The base namespace is `EmberNet\Core` which is mapped by PSR-4 to `./src`

## Common Commands

PHP is not installed on the host. All PHP commands run via `docker exec` into the running container:

```bash
# Run all tests
docker exec embernet-core-api vendor/bin/phpunit

# Run a single test file
docker exec embernet-core-api vendor/bin/phpunit tests/Path/To/SomeTest.php

# Clear cache
docker exec embernet-core-api php bin/console cache:clear

# Run database migrations
docker exec embernet-core-api php bin/console doctrine:migrations:migrate

# Generate a new migration after entity changes
docker exec embernet-core-api php bin/console doctrine:migrations:diff

# Consume message queues (run in separate workers)
docker exec embernet-core-api php bin/console messenger:consume sensorcheck
docker exec embernet-core-api php bin/console messenger:consume sensefetch

# Sensor management CLI
docker exec embernet-core-api php bin/console embernet:sensors:list
docker exec embernet-core-api php bin/console embernet:sensors:upsert <name> <identifier> <endpoint_url> <auth_token> <interval_seconds> [confirm_url] [sensor_type] [analysis_interval_seconds] [uuid]
docker exec embernet-core-api php bin/console embernet:sensors:remove <uuid>
docker exec embernet-core-api php bin/console embernet:sensors:startcheck
```

## Architecture

### Async Message Flow

The core data-fetching pipeline is fully asynchronous via Symfony Messenger:

1. **Trigger**: `SensorCheckCommand` / Scheduler dispatches `SensorCheckMessage` → `sensorcheck` queue
2. **Check**: `SensorCheckMessageHandler` queries for sensors where `next_run_at <= now`, dispatches one `SensorFetchDataMessage` per due sensor → `sensefetch` queue
3. **Fetch**: `SensorFetchDataHandler` GETs data from `sensor.endpoint_url` (Bearer auth), saves each entry atomically as `RawSensorData` + `SensorDataPoint` (via `SensorDataPersistenceService`), increments `SensorAnalysisState.unanalysed_points_count`, then POSTs confirmation to `sensor.confirm_url`

Sensor endpoints must return `{"status": "ok", "data": [...]}`. Each data entry must contain `id`, `tempsensor` (float), and `created_at` (ISO 8601). Confirmation endpoint must return `{"status": "ok", "transmittedRows": N}` where N matches saved row count.

### AI Analysis Flow

An external AI system polls `GET /api/v1/analysis-states` to find sensors with pending data points, fetches the data, analyses it, and posts results back:

- `POST /api/v1/analysis-results` — saves `AiAnalysisResult`, resets `SensorAnalysisState.unanalysed_points_count` to 0, sets `last_analysis_at`, and marks the relevant `SensorDataPoint` entries as analysed (`ai_analysed_at`)

### Message Transports

Configured in `config/packages/messenger.yaml`:
- `sensorcheck` — queue for `SensorCheckMessage`
- `sensorfetch` (queue name `sensorfetch`) — queue for `SensorFetchDataMessage`
- `failed` — failure transport for unhandled messages

Default DSN uses Doctrine backend (`doctrine://default?auto_setup=0`). Can be overridden with `MESSENGER_TRANSPORT_DSN` for AMQP or Redis.

### Scheduler

`src/Schedule.php` implements `ScheduleProviderInterface` with `#[AsSchedule]`. The schedule is stateful (cache-backed) and runs missed tasks. Add recurring messages here using `RecurringMessage`.

### Key Entities

- **`SensorSource`** — sensor configuration: `identifier` (unique slug), `endpoint_url`, `confirm_url`, `auth_token`, `interval_seconds`, `analysis_interval_seconds`, `next_run_at`, `last_success_at`, `sensor_type` (enum), `location` (nullable, informational)
- **`SensorNote`** — free-text notes attached to a sensor: `sensor_identifier`, `note` (TEXT), `created_by` (`SensorNoteCreator` enum), `created_at`
- **`RawSensorData`** — raw JSON blob from a sensor fetch: `data` (LONGTEXT), `sensor_identifier`, `sensor_type`, `is_processed` (set to `true` by `SensorDataPersistenceService` after a `SensorDataPoint` is created)
- **`SensorDataPoint`** — processed measurement: `value` (float), `unit` (enum), `measured_at`, `sensor_identifier`, `sensor_type`, `raw_data_ref` (UUID), `ai_analysed_at` (nullable)
- **`SensorAnalysisState`** — per-sensor AI analysis tracking: `sensor_identifier`, `unanalysed_points_count`, `last_analysis_at`, `next_analyses_due_at`
- **`AiAnalysisResult`** — stored AI analysis result: `sensor_identifier`, `sensor_type`, `analysis_period_from/to`, `status` (enum), `summary`, `findings`, `anomalies`, `recommendation`, `model_used`, `confidence`
- **`MasterAiConversation`** — top-level conversation container: `id` (UUID, can be supplied externally), `title` (nullable), `summary` (nullable TEXT), `summary_updated_at` (nullable), `created_at`, `updated_at`
- **`MasterAiMessage`** — individual message within a conversation: `master_ai_conversation` (FK), `role` (`AiRole` enum: `system`/`assistant`/`user`/`tool_call`/`tool_result`), `content` (TEXT), `input_tokens`, `output_tokens`, `total_tokens`, `cached_tokens`, `reasoning_tokens` (all nullable int), `created_at`

All entities use UUID v7 primary keys (binary). Doctrine underscore naming strategy maps camelCase properties to snake_case columns.

### REST API Endpoints

All routes are under `/api/v1/` and require `Authorization: Bearer <EMBERNET_API_TOKEN>`.

| Method | Path | Controller | Status |
|---|---|---|---|
| GET | `/api/v1/getsensors` | `GetSensorsController` | Implemented |
| GET | `/api/v1/analysis-states` | `GetAnalysisStatesController` | Implemented (`?limit=N` query param) |
| POST | `/api/v1/analysis-results` | `SaveAiAnalysedResultsController` | Implemented |
| GET | `/api/v1/sensor-datapoints` | `GetSensorDataPointsController` | Stub |
| GET | `/api/v1/sensor-stats` | `GetSensorStatisticsController` | Stub |
| GET | `/api/v1/analysis-history` | `GetAnalysedHistoryController` | Stub |
| GET | `/api/v1/sensor-notes` | `GetSensorNotesController` | Implemented (`?sensor_identifier=` required, `?limit=N` optional) |
| GET | `/api/v1/getrawdata` | `GetRawDataController` | Implemented (`?sensor_identifier=` required, `?limit=N` optional, default 10) |
| GET | `/api/v1/master-ai/context` | `GetMasterAiContext` | Implemented (returns prompt config from `config/prompts/master_ai_prompts.yaml`) |
| POST | `/api/v1/master-ai/conversations` | `SaveMasterAiConversation` | Implemented (idempotent: pass `conversation_id` to reuse existing) |
| GET | `/api/v1/master-ai/conversations/{id}/messages` | `GetMasterAiConversation` | Implemented (`?limit=N` optional, default 20; ordered ASC by `created_at`) |
| POST | `/api/v1/master-ai/conversations/{id}/messages` | `SaveMasterAiMessage` | Implemented (`role`: `system`/`assistant`/`user`/`tool_call`/`tool_result`; `content` required; optional `usage` object) |
| GET | `/api/v1/master-ai/conversations/list` | `GetMasterAiConversationList` | Implemented (returns all conversations ordered DESC by `created_at`; key `conversations` in response) |
| DELETE | `/api/v1/master-ai/conversation` | `DeleteMasterAiConversation` | Implemented (body: `conversation_id`; 404 if not found, 400 if missing) |
| PATCH | `/api/v1/master-ai/conversations/{id}/title` | `UpdateMasterAiConversation` | Implemented (body: `title`; nullable; 404 if not found) |
| PATCH | `/api/v1/master-ai/conversations/{id}/summary` | `UpdateMasterAiConversation` | Implemented (body: `summary`; sets `summary_updated_at`; 404 if not found) |

`POST /api/v1/analysis-results` expects `{"status": "ok", "data": "<JSON-encoded AiAnalysisResult string>"}`. The `data` field must be a JSON string (not a nested object) as it is passed directly to `SerializerInterface::deserialize()`.

### Adding a New Sensor Type

1. Add a value to `src/Enum/SensorType.php`
2. Add a corresponding value to `src/Enum/SensorUnit.php` if needed
3. Add a `match` arm in `SensorFetchDataHandler::__invoke()` calling a new `handle<Type>Sensor()` method
4. The new handler method must return an array of saved IDs and use `SensorDataPersistenceService::persistRawAndDataPointData()` for atomic persistence

### Custom Exceptions

All custom exceptions are in `src/Exception/`. `PersistensException` wraps Doctrine errors and exposes `getRootCause()`. `ValidatorException` carries a `$field` property for field-level errors. `SensorStateNotFoundException` is thrown by `SensorFetchDataHandler` when no `SensorAnalysisState` exists for a sensor — every sensor must have a matching state entry.

## Environment Variables

Defined per-environment in `.env.dev`, `.env.test`, and `.env.local` (not committed):

| Variable | Purpose |
|---|---|
| `APP_ENV` | `dev` / `test` / `prod` |
| `APP_SECRET` | Symfony secret |
| `DATABASE_URL` | Full MariaDB DSN |
| `MESSENGER_TRANSPORT_DSN` | Messenger backend DSN |
| `EMBERNET_API_TOKEN` | Bearer token for all `/api/v1/` routes |

The dev environment (`APP_ENV=dev`) expects MariaDB at `mariadb-devcontainer:3306` as configured in `.devcontainer/`. The test environment uses `embernet_test` database (Doctrine appends `_test` automatically).

## Validation Rules (`SensorSourceValidator`)

- `identifier`: 3–64 chars, lowercase alphanumeric + single dashes, no leading/trailing/double dashes (`/^[a-z0-9]+(?:-[a-z0-9]+)*$/`)
- `interval_seconds`: 10–86400
- `analysis_interval_seconds`: same range as `interval_seconds`, but optional — only validated when not `null`
- `uuid`: RFC4122 format (only required for updates)

## Test Architecture

145 tests, 3 layers. Require `embernet_test` DB with migrations applied. Run with `vendor/bin/phpunit`.

### Layer 1 — Unit Tests (`tests/Unit/`)
Pure PHP, no kernel, no DB. Use `PHPUnit\Framework\TestCase`.

| File | What is tested |
|---|---|
| `Unit/Exception/ValidatorExceptionTest` | `field` property, `[field] message` format, exception chain |
| `Unit/Exception/PersistensExceptionTest` | `getRootCause()` traversal (0, 1, n levels) |
| `Unit/Validator/SensorSourceValidatorTest` | All boundary values and regex rules for identifier, interval, UUID |
| `Unit/Service/SensorSourceServiceTest` | `add/update/delete/setNextRunAt` — mock repository, validator integration, null-return on invalid input, `analysis_interval_seconds` handling |

### Layer 2 — Integration Tests (`tests/Integration/`)
`KernelTestCase` + DAMA DoctrineTestBundle (transaction rollback per test). Real DB, no HTTP.

| File | What is tested |
|---|---|
| `Integration/Repository/SensorSourceRepositoryTest` | `findAll`, `findByUuid`, `findDueTo` (enabled/disabled, past/null/future `next_run_at`), `save`, `remove`, `location` field (set/null) |
| `Integration/Repository/RawSensorDataRepositoryTest` | `save`, `findAll` ordering by `created_at`, limit enforcement |
| `Integration/Repository/SensorNoteRepositoryTest` | `save`, `findBySensorIdentifier` (matching/non-matching, limit), empty result for unknown identifier |
| `Integration/MessageHandler/SensorCheckMessageHandlerTest` | Due sensors found → `next_run_at` updated to `now+interval`, `SensorFetchDataMessage` dispatched per sensor (mock bus) |
| `Integration/MessageHandler/SensorFetchDataHandlerTest` | GET→save→POST flow with `MockHttpClient`; bad status, row-count mismatch, empty data. Each fixture creates a matching `SensorAnalysisState`. |
| `Integration/Controller/SaveAiAnalysedResultsControllerTest` | HTTP POST happy path: `AiAnalysisResult` persisted, `SensorAnalysisState` updated, `SensorDataPoint` entries marked as analysed. Error case: `status: error` returns 500, nothing persisted. |
| `Integration/Repository/MasterAiConversationRepositoryTest` | `save`, `find` null for unknown UUID, external ID preserved, title + summary persisted, `findAllOrdered` (DESC order, limit), `remove` |
| `Integration/Repository/MasterAiMessageRepositoryTest` | `save`, isolation between conversations, `findByConversationId` limit, empty result for unknown conversation, ordering ASC by `created_at` |
| `Integration/Controller/GetRawDataControllerTest` | Sensor isolation (only queried sensor returned), empty result, missing `sensor_identifier` → 500, 401 |
| `Integration/Controller/GetMasterAiContextControllerTest` | Returns `model` and `base_prompt` fields, 401 |
| `Integration/Controller/SaveMasterAiConversationControllerTest` | Create without ID, idempotent with existing ID, create with new external ID, 401 |
| `Integration/Controller/SaveMasterAiMessageControllerTest` | Happy path (role + content persisted in DB), `assistant`/`tool_call`/`tool_result` roles, missing/invalid role → 400, missing content → 400, unknown conversation → 404, optional `usage` token fields, 401 |
| `Integration/Controller/GetMasterAiConversationControllerTest` | Returns conversation + messages with correct content/role, ASC ordering via HTTP, limit query param, empty conversation, unknown conversation → 404, 401 |
| `Integration/Controller/GetMasterAiConversationListControllerTest` | Empty list (`conversations: []`), single conversation, multiple conversations, field presence (id/title/createdAt/updatedAt), 401 |
| `Integration/Controller/DeleteMasterAiConversationControllerTest` | Happy path (DB entry removed, `conversation_id` returned), unknown ID → 404, missing param → 400, 401 |
| `Integration/Controller/UpdateMasterAiConversationControllerTest` | `PATCH /title`: happy path + DB verify, null clears title, 404, 401; `PATCH /summary`: happy path + `summary_updated_at` set, title untouched, 404, 401 |

### Layer 3 — Flow Tests (`tests/Flow/`)
Full handler chain without external HTTP. Real repos, `MockHttpClient`, handlers manually chained.

| File | What is tested |
|---|---|
| `Flow/SensorDataFlowTest` | Complete pipeline: sensor created → check handler → fetch handler → `RawSensorData` + `SensorDataPoint` stored (`is_processed = true`); multiple sensors; disabled sensor excluded |

### PHPUnit 13 Conventions
- DataProvider: `#[DataProvider('methodName')]` attribute (docblock `@dataProvider` unsupported)
- `createStub()` for dependencies with no invocation expectations; `createMock()` + `expects()` when verifying calls
- `$this->any()` is deprecated — use a concrete constraint or `createStub()`
