# EmberNet — Datenflussddiagramm

Dieses Dokument zeigt den vollständigen Datenfluss im EmberNet-Netzwerk: von der physikalischen Sensormessung über die KI-Analyse bis hin zur Chat-Interaktion und proaktiven KI-Aufgaben. Beispielintervalle sind realen Konfigurationswerten entnommen.

---

```mermaid
flowchart TB

    %% ─────────────────────────────────────────────
    %% HARDWARE-EBENE
    %% ─────────────────────────────────────────────
    subgraph HW["🔌 Hardware — Raspberry Pi"]
        DS18B20["DS18B20\n1-Wire Temperatursensor\n/sys/bus/w1/devices/28-xxxx"]
    end

    %% ─────────────────────────────────────────────
    %% SENSOR-SERVICE (Raspberry Pi Container)
    %% ─────────────────────────────────────────────
    subgraph WLS["📡 embernet-water-level-sensor  (Raspberry Pi Container)"]
        direction TB
        WLS_SCHED["⏱ ReadTemperatureCommand\nAsPeriodicTask — alle 5 Min"]
        WLS_LOCAL[("MariaDB lokal\nTempData\n is_transmitted = false/true")]
        WLS_GETTEMP["GET /api/v1/tempdata\n→ max. 500 Einträge\n   where is_transmitted = false"]
        WLS_CONFIRM["POST /api/v1/confirm\n→ markiert IDs als übertragen"]

        WLS_SCHED -->|"°C messen + Entity\npersistieren"| WLS_LOCAL
        WLS_LOCAL -.->|"unübertragene Daten\nexponieren"| WLS_GETTEMP
        WLS_CONFIRM -->|"is_transmitted = true\nfür bestätigte IDs"| WLS_LOCAL
    end

    %% ─────────────────────────────────────────────
    %% CORE-API (zentrales Backend)
    %% ─────────────────────────────────────────────
    subgraph CORE["🗄️ embernet-core-api"]
        direction TB

        CORE_SCHED["⏱ SensorCheckCommand\nAsPeriodicTask — alle 1 Min"]
        Q_CHECK[["Queue: sensorcheck"]]
        CORE_CHECK_H["SensorCheckMessageHandler\n→ findet Sensoren\n   where next_run_at ≤ jetzt\n→ next_run_at += interval_seconds\n→ dispatcht SensorFetchDataMessage\n   pro fälligem Sensor"]
        Q_FETCH[["Queue: sensorfetch"]]
        CORE_FETCH_H["SensorFetchDataHandler\n→ GET Sensordaten (Bearer Auth)\n→ speichert RawSensorData\n→ speichert SensorDataPoint\n→ unanalysed_points_count++\n→ POST /confirm an Sensor"]

        CORE_DB[("MariaDB\n──────────────────\nSensorSource\n  identifier, interval_seconds\n  analysis_interval_seconds\n  next_run_at\nRawSensorData\nSensorDataPoint\n  ai_analysed_at\nSensorAnalysisState\n  unanalysed_points_count\n  next_analyses_due_at\nAiAnalysisResult\nMasterAiConversation\nMasterAiMessage\nEmberScheduledTask\n  cron_expression\n  execute_prompt\n  next_run_at")]

        CORE_SCHED -->|"dispatch\nSensorCheckMessage"| Q_CHECK
        Q_CHECK --> CORE_CHECK_H
        CORE_CHECK_H -->|"next_run_at aktualisieren\nBsp: + 600s = 10 Min"| CORE_DB
        CORE_CHECK_H -->|"SensorFetchDataMessage\npro fälligem Sensor"| Q_FETCH
        Q_FETCH --> CORE_FETCH_H
        CORE_FETCH_H -->|"RawSensorData + SensorDataPoint\nunanalysed_points_count++"| CORE_DB
    end

    %% ─────────────────────────────────────────────
    %% AI-WORKER
    %% ─────────────────────────────────────────────
    subgraph AI["🤖 embernet-ai"]
        direction TB
        AI_SCHED["⏱ Symfony Scheduler\nalle 30 Minuten"]
        AI_CMD["embernet:run-analysis"]
        AI_SVC["AnalysisService\n→ GET /api/v1/analysis-states\n   (next_analyses_due_at ≤ jetzt)\n→ pro Sensor mit pending Daten:\n   GET /sensor-datapoints\n   GET /sensor-notes\n   GET /analysis-history\n→ AnalysisContextBuilder\n→ AiPromptBuilder\n→ AiBackendClient.chat()\n→ AiAnalysisResultMapper\n→ POST /api/v1/analysis-results"]
        AI_BACKEND[("🤖 AI Backend\nOpenAI API\noder Ollama\n(konfigurierbar)")]

        AI_SCHED --> AI_CMD --> AI_SVC
        AI_SVC <-->|"System-Prompt + Kontext\n(HTTP JSON)"| AI_BACKEND
    end

    %% ─────────────────────────────────────────────
    %% AUTH-SERVICE (separater Dienst)
    %% ─────────────────────────────────────────────
    subgraph AUTH["🔐 embernet-auth"]
        direction LR
        AUTH_LOGIN["POST /api/v1/login\n→ JWT (RS256, 1h TTL)\n   + RefreshToken (30d)"]
        AUTH_VALIDATE["POST /api/v1/validate\n→ Signatur + Ablauf + Revokation"]
        AUTH_REFRESH["POST /api/v1/refresh\n→ Token-Rotation\n   alter Token revoziert"]
        AUTH_LOGOUT["POST /api/v1/logout\n→ beide Tokens revoziert"]
        AUTH_DB[("MariaDB\nusers\nrefresh_tokens\nrevoked_tokens")]

        AUTH_LOGIN & AUTH_VALIDATE & AUTH_REFRESH & AUTH_LOGOUT <--> AUTH_DB
    end

    %% ─────────────────────────────────────────────
    %% HUB (OpenAI-Gateway)
    %% ─────────────────────────────────────────────
    subgraph HUB["🌐 embernet-hub"]
        direction TB
        HUB_EP["POST /api/v1/chat\nChatController"]
        HUB_CTX["MasterAiContextService\n→ GET /master-ai/context\n   (Modell + System-Prompt)\n→ POST /master-ai/conversations\n   (Conversation sicherstellen)\n→ GET /conversations/{id}/messages\n   (History, max. 20)"]
        HUB_LOOP["AgentLoopService\n→ POST OpenAI /v1/responses (SSE)\n→ event:token → an Client streamen\n→ Tool Calls dispatchen\n→ Tool Results in Input aufnehmen\n→ Loop bis keine Tool Calls mehr\n→ event:done + persistieren"]
        HUB_MCP["MCP Tool Clients\n────────────────────────\nCoreApiMcpClient\n  → Sensordaten, Analysen, Notizen,\n    Konversationen, ScheduledTasks\nWebSearchMcpClient\nFetchUrlMcpClient"]
        OPENAI_API[("☁️ OpenAI\nResponses API\n/v1/responses\nSSE Stream")]

        HUB_PRO_SCHED["⏱ ProactiveScheduler\ncron: * * * * *\n(jede Minute)"]
        HUB_PRO_H["ProactiveTaskHandler\n→ GET /scheduled-tasks/due\n→ pro fälliger Aufgabe:\n   POST /master-ai/conversations\n   buildProactiveContext()\n   AgentLoop (kein SSE-Client)\n→ PATCH /scheduled-tasks/{id}\n   last_run_at + next_run_at"]

        HUB_EP --> HUB_CTX --> HUB_LOOP
        HUB_LOOP <-->|"SSE Stream +\nTool Calls (function_call)"| OPENAI_API
        HUB_LOOP -->|"Tool Dispatch"| HUB_MCP
        HUB_PRO_SCHED -->|"CheckProactiveTasksMessage"| HUB_PRO_H
        HUB_PRO_H -->|"buildProactiveContext()\n+ run()"| HUB_LOOP
    end

    %% ─────────────────────────────────────────────
    %% WEBCLIENT + USER
    %% ─────────────────────────────────────────────
    subgraph CLIENT["💻 embernet-chat-webclient"]
        VUE["Vue 3 SPA\nConversationSidebar ← ChatWindow → MessageList\n             MessageInput"]
    end

    USER(["👤 Benutzer\n(Browser)"])

    %% ─────────────────────────────────────────────
    %% VERBINDUNGEN
    %% ─────────────────────────────────────────────

    %% Hardware → WLS
    DS18B20 -->|"1-Wire Bus\nTemperaturwert"| WLS_SCHED

    %% Core-API → WLS (Sensor-Fetch-Zyklus)
    CORE_FETCH_H -->|"GET /api/v1/tempdata\nAuthorization: Bearer\n📋 Bsp: Sensor alle 600s = 10 Min"| WLS_GETTEMP
    WLS_GETTEMP -->|"{'status':'ok',\n 'data':[{id, tempsensor, created_at}]}"| CORE_FETCH_H
    CORE_FETCH_H -->|"POST /api/v1/confirm\n{type:'localTemp', ids:[42,43,44]}"| WLS_CONFIRM

    %% embernet-ai ↔ Core-API
    AI_SVC -->|"GET /api/v1/analysis-states\nGET /api/v1/sensor-datapoints\nGET /api/v1/sensor-notes\nGET /api/v1/analysis-history"| CORE_DB
    CORE_DB -->|"pending Sensoren + Messwerte\n+ Notizen + Analysehistory"| AI_SVC
    AI_SVC -->|"POST /api/v1/analysis-results\n→ AiAnalysisResult speichern\n→ unanalysed_points_count = 0\n→ SensorDataPoints.ai_analysed_at setzen\n→ next_analyses_due_at += interval\n📋 Bsp: + 1800s = 30 Min"| CORE_DB

    %% Hub ↔ Core-API (Chat-Kontext)
    HUB_CTX <-->|"Prompt / Modell /\nKonversationshistory"| CORE_DB
    HUB_LOOP -->|"POST /conversations/{id}/messages\n(user, assistant, tool_call, tool_result)"| CORE_DB
    HUB_MCP <-->|"Tool-Calls: Sensordaten,\nAnalysen, Notizen,\nScheduledTasks"| CORE_DB
    HUB_PRO_H <-->|"GET /scheduled-tasks/due\nPATCH /scheduled-tasks/{id}"| CORE_DB

    %% User ↔ Auth
    USER -->|"Login: Username + Passwort"| AUTH_LOGIN
    AUTH_LOGIN -->|"JWT (1h) + RefreshToken (30d)"| USER

    %% User ↔ Webclient
    USER <-->|"HTTPS / Browser"| VUE

    %% Webclient ↔ Hub
    VUE -->|"POST /api/v1/chat\n{message, conversation_id}\nAuthorization: Bearer JWT"| HUB_EP
    HUB_LOOP -->|"SSE event:token → Text-Chunks\nSSE event:done → conversationId"| VUE

    %% Auth → Services (JWT-Validierung)
    AUTH_VALIDATE -.->|"JWT wird bei jedem\neingehenden Request\nvalidiert (Bearer)"| HUB_EP
    AUTH_VALIDATE -.->|"JWT wird validiert"| CORE_DB

    %% ─────────────────────────────────────────────
    %% STYLING
    %% ─────────────────────────────────────────────
    classDef scheduler  fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#000
    classDef queue      fill:#dbeafe,stroke:#2563eb,stroke-width:2px,color:#000
    classDef database   fill:#d1fae5,stroke:#059669,stroke-width:2px,color:#000
    classDef external   fill:#f3e8ff,stroke:#7c3aed,stroke-width:2px,color:#000
    classDef hardware   fill:#fee2e2,stroke:#dc2626,stroke-width:2px,color:#000
    classDef user       fill:#f0fdf4,stroke:#16a34a,stroke-width:2px,color:#000

    class CORE_SCHED,AI_SCHED,WLS_SCHED,HUB_PRO_SCHED scheduler
    class Q_CHECK,Q_FETCH queue
    class CORE_DB,WLS_LOCAL,AUTH_DB database
    class OPENAI_API,AI_BACKEND external
    class DS18B20 hardware
    class USER user
```

---

## Intervall-Übersicht

| Service | Mechanismus | Intervall | Konfigurationsort |
|---|---|---|---|
| **WLS** ReadTemperatureCommand | `#[AsPeriodicTask]` | **5 Minuten** | Code (`ReadTemperatureCommand.php`) |
| **Core-API** SensorCheckCommand | `#[AsPeriodicTask]` | **1 Minute** | Code (`SensorCheckCommand.php`) |
| **Core-API** Sensor-Fetch pro Sensor | `SensorSource.interval_seconds` | **konfigurierbar** (Bsp. 600s = 10 Min) | DB (`embernet:sensors:upsert`) |
| **embernet-ai** RunAnalysisCommand | `RecurringMessage::every()` | **30 Minuten** | Code (`Schedule.php`) |
| **Core-API** Analyse-Bereitschaft pro Sensor | `SensorAnalysisState.next_analyses_due_at` | **konfigurierbar** (Bsp. 1800s = 30 Min) | DB (`analysis_interval_seconds`) |
| **Hub** ProactiveScheduler | Cron `* * * * *` | **1 Minute** | Code (`ProactiveScheduler.php`) |
| **Hub** proaktive Aufgaben | `EmberScheduledTask.cron_expression` | **frei konfigurierbar** | DB via MCP-Tool |
| **Auth** JWT TTL | `lexik/jwt-authentication-bundle` | **1 Stunde** | Config (`lexik_jwt_authentication.yaml`) |
| **Auth** RefreshToken TTL | Entity-Logik | **30 Tage** | Code (`RefreshToken.php`) |

## Beispiel-Zeitlinie (Bsp.-Konfiguration: Sensor-Fetch 10 Min, Analyse 30 Min)

```
T+00:00  WLS: Temperatur gelesen → lokal gespeichert (is_transmitted=false)
T+01:00  Core-API: SensorCheck → Sensor fällig → SensorFetchDataMessage dispatcht
T+01:00  Core-API: GET /tempdata → Daten holen → RawSensorData + SensorDataPoint → POST /confirm
T+05:00  WLS: Temperatur gelesen → lokal gespeichert
T+06:00  Core-API: SensorCheck → Sensor noch nicht fällig (next_run_at = T+11:00)
T+10:00  WLS: Temperatur gelesen → lokal gespeichert
T+11:00  Core-API: SensorCheck → Sensor fällig → fetch + speichern (unanalysed_points_count = 3)
...
T+30:00  embernet-ai: Scheduler feuert → GET /analysis-states → 1 Sensor mit pending Daten
T+30:00  embernet-ai: GET /sensor-datapoints → Prompt bauen → AI Backend → POST /analysis-results
T+30:00  Core-API: AiAnalysisResult gespeichert, unanalysed_points_count = 0,
                   next_analyses_due_at = T+60:00
T+60:00  embernet-ai: Scheduler feuert → Sensor noch nicht fällig (next_analyses_due_at = T+60)
         → kein API-Call nötig, da findByDueTo leer zurückgibt
```

## Dienst-Unabhängigkeit

| Dienst | Abhängigkeit von Core-API | Abhängigkeit von anderen Diensten |
|---|---|---|
| **WLS** | Passiv: wartet auf Fetch-Request | Keine |
| **embernet-ai** | Aktiv: pollt + schreibt | Keine (direkt an AI-Backend) |
| **embernet-hub** | Aktiv: Context, Nachrichten, Tasks | OpenAI (extern) |
| **embernet-chat-webclient** | Indirekt via Hub | embernet-hub |
| **embernet-auth** | Keine | Keine (standalone) |
| **embernet-core-api** | — (ist das Zentrum) | WLS (Fetch), embernet-auth (JWT-Prüfung) |
