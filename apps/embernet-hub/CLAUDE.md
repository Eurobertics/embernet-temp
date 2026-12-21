# embernet-hub — CLAUDE.md

## Projektrolle

**embernet-hub** ist das Gateway zwischen dem EmberNet-Netzwerk (lokale Sensoren & Services, verwaltet durch embernet-core-api) und der externen Master-KI (OpenAI). Der Service empfängt Chat-Anfragen, reichert sie mit Kontext aus der Core-API an und streamt OpenAI-Antworten per SSE zurück.

## Tech Stack

- **PHP 8.4** / **Symfony 8.0**
- **Nginx + PHP-FPM + Supervisor** (Docker, Alpine für Prod)
- **PHPUnit 13** für Tests
- **OpenAI Responses API** (`/v1/responses`) — nicht die Chat-Completions-API

## Architektur

```
POST /api/v1/chat
    → [TokenAuthenticator] Bearer-Token-Prüfung
    → ChatController
        → MasterAiContextService::buildContext()
            → HubHttpClient → Core-API: GET master-ai/context (Prompt + Modell)
            → HubHttpClient → Core-API: POST conversations (sicherstellen dass Conversation existiert)
            → HubHttpClient → Core-API: GET conversations/{id}/messages (History)
        → MasterAiMessageService::persistUserMessage()
            → HubHttpClient → Core-API: POST conversations/{id}/messages
        → OpenAI API (SSE-Stream)
            → bei response.output_text.delta → SSE event: token
            → bei response.completed → persistAssistantMessage() + SSE event: done
```

## Wichtige Konventionen

### OpenAI Responses API Format
Das Projekt nutzt `/v1/responses`, nicht `/v1/chat/completions`. Das Input-Format unterscheidet sich:
- Assistant-Nachrichten → `type: "output_text"`
- Alle anderen Nachrichten → `type: "input_text"`

### HubHttpClient
Alle Aufrufe zur Core-API laufen über `HubHttpClient::buildApiRequest()`. Die Core-API antwortet immer im Format `{"status": "ok", "data": {...}}`. Bei `status != "ok"` oder non-200 wird eine `RuntimeException` geworfen.

### Neue Endpunkte / Features
Muster für Erweiterungen:
1. Neuer Endpunkt → neuer Controller unter `src/Controller/`
2. Business-Logik → neuer Service unter `src/Service/`
3. Core-API-Aufrufe → über `HubHttpClient` (nie direkt `HttpClientInterface` für die Core-API verwenden)
4. DTOs für Datenstrukturen → unter `src/Dto/`

## Tests

### Ausführen
```bash
php bin/phpunit
php bin/phpunit --testdox        # mit lesbaren Testnamen
php bin/phpunit tests/Unit/Http  # einzelnes Verzeichnis
```

### Struktur
```
tests/
├── bootstrap.php
└── Unit/
    ├── Controller/
    │   └── ChatControllerTest.php
    ├── Http/
    │   └── HubHttpClientTest.php
    ├── Security/
    │   ├── ApiAuthenticationEntryPointTest.php
    │   └── TokenAuthenticatorTest.php
    └── Service/
        ├── MasterAiContextServiceTest.php
        └── MasterAiMessageServiceTest.php
```

### Test-Konventionen

**Mocking:**
- Externe Abhängigkeiten (OpenAI, Core-API) werden immer vollständig gemockt — keine echten Netzwerk-Calls in Tests
- `HubHttpClient` wird als Mock übergeben; nie echte HTTP-Calls in Unit Tests
- PHPUnit 13 prüft Return-Typen strict: `void`-Methoden dürfen kein `->willReturn(null)` haben

**SSE-Tests im ChatController:**
- `FakeResponseStream` (definiert in `ChatControllerTest.php`) implementiert `ResponseStreamInterface` und liefert Mock-Chunks
- Output-Capture erfordert **doppeltes Buffering**, da der Controller `ob_flush()` aufruft:
  ```php
  ob_start();      // äußerer Buffer sammelt alles
  ob_start();      // innerer Buffer, ob_flush() pusht in äußeren
  $response->sendContent();
  ob_end_flush();  // Rest aus innerem in äußeren flushen
  return ob_get_clean();
  ```
- SSE-Chunks können über `buildCompletedChunk()` und `makeChunk()` Helper-Methoden konstruiert werden

**MasterAiContextService Mock-Konfiguration:**
Der Service macht drei `buildApiRequest`-Aufrufe. Das Mock nutzt `willReturnCallback` und unterscheidet anhand von Methode + URI:
```php
if ($method === 'GET' && str_contains($uri, 'context'))   → Prompt-Daten
if ($method === 'POST' && str_contains($uri, 'conversations')) → []
if ($method === 'GET' && str_contains($uri, 'messages'))  → Message-History
```

### Neue Tests schreiben
- Namenskonvention: `MethodName_Szenario_ErwartetesErgebnis`
- Für neue Services: Mock von `HubHttpClient` als Abhängigkeit
- Für neue Controller: `FakeResponseStream`-Pattern für Streaming-Tests wiederverwenden
- Integrationstests (gegen echte Core-API oder OpenAI) gehören **nicht** in `tests/Unit/`

## Umgebungsvariablen

| Variable | Beschreibung |
|---|---|
| `EMBERNET_API_TOKEN` | Bearer-Token für eingehende Requests |
| `EMBERNET_CORE_API_URL` | URL der embernet-core-api (z.B. `http://embernet-core-api/`) |
| `OPENAI_API_KEY` | OpenAI API Key |
| `OPENAI_ENDPOINT` | OpenAI Endpoint (Standard: `https://api.openai.com/v1/responses`) |
