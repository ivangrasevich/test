# Задача: Интеграция с сервисом Ивана + Выписки

> Создан: 2026-05-17  
> Обновлён: 2026-05-18  
> Статус: НЕ НАЧАТА (сохранено для будущей сессии)  
> Ветка: создать новую от `master`  
> Текущий фокус: **выписки**. Платежи через Ивана — следующий этап, архитектура та же.

---

## 1. Контекст: три сервиса

### 1.1 Magma (инициатор)
- Основной бэкенд компании, инициирует все бизнес-запросы
- Отправляет запросы на выписки в этот модуль, получает результаты через вебхук
- Аутентификация: `GATE_ACCESS_KEY` (shared secret, SHA-256 хэш в БД) — уже реализовано

### 1.2 Этот модуль (magma-bank-service)
- Промежуточный сервис между Магмой и банками
- Уже реализованы платёжные интеграции: **IBANQ**, **FCB**, **Narvi**
- **Новая задача (этот этап):** выписки — для своих провайдеров (IBANQ и др.) и через сервис Ивана
- **Следующий этап:** платежи через сервис Ивана (российские банки)

### 1.3 Приватный сервис Ивана
- Развёрнут локально на ПК Ивана, **нет публичного доступа извне**
- Уже реализованы интеграции с российскими банками через **SFTP**
- **Ключевое ограничение:** этот модуль НЕ МОЖЕТ сам обратиться к сервису Ивана.
  Только сервис Ивана может обращаться к этому модулю (outbound only).
- На стороне Ивана работает **cron job**, которая периодически опрашивает этот модуль,
  забирает новые задачи и возвращает результаты.

---

## 2. Что такое выписка (bank statement)

Выписка — это история движений по счёту провайдера за период.

У каждого провайдера (IBANQ, FCB, Narvi, российские банки) есть один или несколько
счетов с реальным балансом. Когда создаётся платёж — сумма списывается с этого счёта.
Когда приходит пополнение — зачисляется на счёт.

Пример:
```
Провайдер: IBANQ
Счёт: EUR (walletId: e087ee54-..., IBAN: GB27IFXS23229000000001)
Период: 01.05.2026 — 17.05.2026
Входящий остаток: €50,000

+ €10,000   10.05.2026   Пополнение от клиента A       (credit)
- €5,000    12.05.2026   Платёж → ООО Ромашка           (debit)
- €2,000    15.05.2026   Платёж → ИП Иванов             (debit)

Исходящий остаток: €53,000
```

**Зачем нужны выписки:**
- Сверка: платёж создан — реально ли деньги ушли?
- Контроль баланса счёта
- Отчётность для клиентов Магмы

---

## 3. Разделение провайдеров (кто что обрабатывает)

Определяется вручную через конфиг. Никакой автоматической логики:

```php
// config/providers.php
return [
    'ivan' => ['tinkoff', 'sberbank', 'raiffeisen', 'vtb'],  // российские банки — Иван
    'self' => ['ibanq', 'fcb', 'narvi'],                      // свои интеграции
];
```

`source` (`self` или `ivan`) хранится в `provider_accounts.source` — определяется один раз
при создании счёта в админке и дальше используется автоматически.

---

## 4. Архитектура взаимодействия

```
Magma
  │  POST /api/gate/statements/request
  ▼
[magma-bank-service]
  │
  ├── source=self  → FetchStatementJob → IBANQ API / Narvi API / ...
  └── source=ivan  → statement_request остаётся со статусом new
                       ↑
                       │ Иван сам опрашивает (cron job)
                       │ GET /api/ivan/statements/pending
                       │ POST /api/ivan/statements/{id}/ack
                       │ POST /api/ivan/statements/{id}/complete
  │
  ▼ (оба пути пишут сюда)
statement_transactions (единая таблица)
  │
  ├── auto_send=true  → SendTransactionToMagmaJob (сразу)
  └── auto_send=false → ждёт ручного подтверждения в админке
  │
  ▼
Webhook → Magma
```

### Механизм cron job у Ивана

```
[cron job на стороне Ивана, каждые N минут]

1. GET /api/ivan/statements/pending
       → statement_requests WHERE source=ivan AND status=new

2. POST /api/ivan/statements/{id}/ack
       → status: new → processing (SELECT FOR UPDATE, защита от двойной обработки)

3. Иван идёт в банк через SFTP, получает транзакции

4. POST /api/ivan/statements/{id}/complete
       → возвращает список транзакций
```

---

## 5. База данных: 3 новые таблицы

### 5.1 `provider_accounts` — счета провайдеров

Один провайдер может иметь несколько счетов (IBANQ EUR + IBANQ GBP — это два разных аккаунта).
Все выписки и транзакции привязаны к конкретному счёту.

Для IBANQ: счёт = `wallet_id + currency` (один кошелёк, разные валюты).

```sql
CREATE TABLE provider_accounts (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id      BIGINT UNSIGNED NOT NULL,
    provider       VARCHAR(50) NOT NULL,       -- 'ibanq', 'tinkoff', 'narvi', ...
    source         ENUM('self','ivan') NOT NULL,

    external_id    VARCHAR(255) NULL,          -- IBANQ: walletId (UUID)
                                               -- Российские банки: номер счёта
    account_number VARCHAR(100) NULL,
    iban           VARCHAR(50) NULL,
    currency       CHAR(3) NOT NULL,

    label          VARCHAR(100) NULL,          -- название для admin UI, напр. "IBANQ EUR Main"
    is_active      BOOLEAN DEFAULT TRUE,

    created_at     TIMESTAMP,
    updated_at     TIMESTAMP,

    UNIQUE KEY uq_provider_account (client_id, provider, external_id, currency),
    INDEX idx_client_provider (client_id, provider)
);
```

### 5.2 `statement_requests` — запросы на выписки от Магмы

```sql
CREATE TABLE statement_requests (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id            BIGINT UNSIGNED NOT NULL,
    provider_account_id  BIGINT UNSIGNED NOT NULL,   -- FK → provider_accounts
    transaction_id       VARCHAR(255) NOT NULL,       -- идемпотентный ключ от Магмы

    status               ENUM('new','processing','completed','failed') DEFAULT 'new',
    source               ENUM('self','ivan') NOT NULL, -- копируется из provider_accounts при создании

    period_from          DATE NOT NULL,
    period_to            DATE NOT NULL,

    -- true  = каждая новая транзакция автоматически уходит в Магму
    -- false = транзакции копятся, админ вручную жмёт "Отправить"
    auto_send_to_magma   BOOLEAN DEFAULT FALSE,

    error_message        TEXT NULL,
    completed_at         TIMESTAMP NULL,
    created_at           TIMESTAMP,
    updated_at           TIMESTAMP,

    UNIQUE KEY uq_transaction_client (transaction_id, client_id),
    INDEX idx_status_source (status, source),
    INDEX idx_provider_account (provider_account_id)
);
```

### 5.3 `statement_transactions` — транзакции (единая таблица для всех источников)

**Дедупликация:** `UNIQUE(provider_account_id, external_transaction_id)`.
Если та же транзакция попадёт в следующий запрос выписки — повторной записи не будет.

```sql
CREATE TABLE statement_transactions (
    id                      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider_account_id     BIGINT UNSIGNED NOT NULL,   -- FK → provider_accounts
    statement_request_id    BIGINT UNSIGNED NOT NULL,   -- FK → statement_requests (первый запрос, который её нашёл)

    -- уникальный ID транзакции от банка (основа дедупликации)
    -- IBANQ: поле id (UUID) из ответа API
    -- Российские банки: согласовать с Иваном (doc_number+date или банковский ref)
    external_transaction_id VARCHAR(255) NOT NULL,

    transaction_date  DATE NOT NULL,
    value_date        DATE NULL,
    doc_number        VARCHAR(100) NULL,

    -- IBANQ отдаёт amount как decimal string ("13324.01") → умножить на 100 → хранить BIGINT
    amount            BIGINT NOT NULL,
    currency          CHAR(3) NOT NULL,

    -- debit  = списание (платёж ушёл клиенту, баланс уменьшился)
    -- credit = зачисление (пополнение счёта, баланс увеличился)
    direction         ENUM('debit','credit') NOT NULL,
    balance_after     BIGINT NULL,

    -- контрагент
    counterparty_name      VARCHAR(255) NULL,   -- IBANQ: otherParty
    counterparty_account   VARCHAR(100) NULL,   -- IBANQ: accountNumber
    counterparty_swift     VARCHAR(20) NULL,    -- IBANQ: swiftBic
    counterparty_sort_code VARCHAR(20) NULL,    -- IBANQ: sortCode
    counterparty_inn       VARCHAR(20) NULL,    -- российские банки
    counterparty_bik       VARCHAR(20) NULL,    -- российские банки

    reference         VARCHAR(255) NULL,        -- IBANQ: reference
    reason_for_return VARCHAR(255) NULL,        -- IBANQ: reasonForReturn
    purpose           TEXT NULL,                -- российские банки: назначение платежа
    bank_ref          VARCHAR(255) NULL,

    -- null = ещё не отправлена в Магму
    -- timestamp = когда отправлена (повторная отправка заблокирована)
    sent_to_magma_at  TIMESTAMP NULL,

    raw_data          JSON NULL,                -- оригинальный ответ от источника (для отладки)
    created_at        TIMESTAMP,

    UNIQUE KEY uq_provider_transaction (provider_account_id, external_transaction_id),
    INDEX idx_provider_account_date (provider_account_id, transaction_date),
    INDEX idx_statement_request (statement_request_id),
    INDEX idx_sent_to_magma (sent_to_magma_at)
);
```

---

## 6. API эндпоинты

### 6.1 Gate (Magma → этот модуль)

Магма передаёт `provider`, `account`, `currency` — этот модуль сам делает `firstOrCreate`
в таблице `provider_accounts`. Магме не нужно знать внутренние ID.

```
POST /api/gate/statements/request
Authorization: Bearer {gate_access_key}

{
    "transaction_id":     "magma-stmt-uuid-1234",
    "provider":           "ibanq",
    "account":            "e087ee54-9208-46b7-bd54-08b953ebc28d",  // IBANQ: walletId
                                                                     // Российские банки: номер счёта
    "currency":           "EUR",
    "period_from":        "2026-05-01",
    "period_to":          "2026-05-17",
    "auto_send_to_magma": false
}

Response 201: { "id": 42, "status": "new" }
```

### 6.2 API для сервиса Ивана

Новая группа роутов: `routes/api_ivan.php`
Middleware: `CheckIvanAccessKey` (отдельный ключ, та же схема что GATE_ACCESS_KEY)

#### Получить новые запросы выписок
```
GET /api/ivan/statements/pending
Authorization: Bearer {ivan_api_key}

Response 200:
{
    "items": [
        {
            "id": 42,
            "status": "new",
            "period_from": "2026-05-01",
            "period_to": "2026-05-17",
            "account": {
                "provider": "tinkoff",
                "external_id": "40702810100000098765",
                "currency": "RUB"
            }
        }
    ]
}
```

#### Взять в работу
```
POST /api/ivan/statements/{id}/ack
Authorization: Bearer {ivan_api_key}

Response 200: { "status": "processing" }
Response 409: { "error": "Already taken" }        -- взято другим воркером
Response 422: { "error": "Invalid status" }       -- уже completed/failed
```

#### Вернуть результат
```
POST /api/ivan/statements/{id}/complete
Authorization: Bearer {ivan_api_key}

// Успех:
{
    "status": "completed",
    "data": {
        "opening_balance": 1000000,
        "closing_balance": 850000,
        "transactions": [
            {
                "external_transaction_id": "ПП-123-2026-05-05",  -- уникальный ID для дедупликации
                "transaction_date": "2026-05-05",
                "value_date":       "2026-05-05",
                "doc_number":       "123",
                "amount":           150000,      -- минорные единицы (копейки)
                "direction":        "debit",
                "balance_after":    850000,
                "counterparty_name":    "ООО Ромашка",
                "counterparty_account": "40702810500000012345",
                "counterparty_inn":     "7701234567",
                "counterparty_bik":     "044525225",
                "purpose":  "Оплата по договору №123",
                "bank_ref": "ПП №123"
            }
        ]
    }
}

// Ошибка:
{
    "status": "failed",
    "error_code": "SFTP_TIMEOUT",
    "error_message": "Не удалось подключиться к банку"
}
```

**Важно:** `external_transaction_id` должен быть стабильным и уникальным для каждой транзакции
в рамках счёта. Если та же транзакция придёт повторно — она не задублируется.

---

## 7. Статусная машина

### statement_request
```
NEW
 │
 ├── source=self → FetchStatementJob запускается сразу
 └── source=ivan → ждёт пока Иван заберёт через GET pending
          │ Иван делает ack
          ▼
     PROCESSING
          │ Иван делает complete / Job завершился
          ├── success → COMPLETED
          └── failure → FAILED
```

### Что происходит с транзакциями при complete/success
```
SaveStatementTransactionsUseCase:
  для каждой транзакции из результата:
    INSERT IGNORE INTO statement_transactions ... (дедупликация)
    если вставлена (новая):
      ├── auto_send=true  → dispatch SendTransactionToMagmaJob
      └── auto_send=false → остаётся в БД, sent_to_magma_at = null

  statement_request.status = completed
  webhook к Магме: "выписка обработана, N новых транзакций"
```

### Отправка транзакции в Магму
```
sent_to_magma_at = null
  │
  ├── авто: SendTransactionToMagmaJob → POST к Магме → sent_to_magma_at = now()
  └── ручная: Админ нажимает "Отправить" → то же самое

sent_to_magma_at != null → повторная отправка заблокирована
```

---

## 8. IBANQ: специфика получения транзакций

Endpoint: `GET /v2/wallets/{walletId}/transactions/{currency}`
- `walletId` берётся из `provider_accounts.external_id`
- Параметры: `dateFrom`, `dateTo`, `type` (debit/credit), `offset`, `limit`
- **Пагинация обязательна** — IBANQ отдаёт ограниченное число записей
  → `FetchStatementJob` делает несколько запросов пока `offset < meta.total`
- **Конвертация суммы:** `amount.amount` — decimal string `"13324.01"` → умножить на 100 → BIGINT
- **`external_transaction_id`** = поле `id` (UUID) из ответа — гарантированно уникален
- Поля в ответе: `id`, `date`, `type`, `amount`, `otherParty`, `reference`,
  `accountNumber`, `swiftBic`, `sortCode`, `reasonForReturn`

---

## 9. Чеклист реализации

### Миграции
- [ ] `create_provider_accounts_table`
- [ ] `create_statement_requests_table`
- [ ] `create_statement_transactions_table`

### Модели
- [ ] `ProviderAccount`
- [ ] `StatementRequest` (relationships: providerAccount, transactions)
- [ ] `StatementTransaction` (relationships: providerAccount, statementRequest)

### Сервисы / провайдеры
- [ ] `config/providers.php` — ivan/self массивы
- [ ] `IbanqStatementProvider` — пагинированный запрос, конвертация суммы
- [ ] `NarviStatementProvider` — уточнить наличие API
- [ ] `FcbStatementProvider` — отложить до документации

### Use Cases
- [ ] `CreateStatementRequestUseCase`
      — `firstOrCreate` в provider_accounts по (client_id, provider, account, currency)
      — source определяется из config('providers.ivan') по полю provider
      — создать StatementRequest, привязать к найденному/созданному ProviderAccount
      — source=self → FetchStatementJob; source=ivan → ничего (Иван сам заберёт)
- [ ] `SaveStatementTransactionsUseCase`
      — INSERT IGNORE для каждой транзакции
      — если новая + auto_send=true → dispatch SendTransactionToMagmaJob
      — обновить StatementRequest.status = completed
- [ ] `SendTransactionToMagmaUseCase`
      — POST вебхук к Магме
      — установить sent_to_magma_at = now()

### Jobs
- [ ] `FetchStatementJob` — source=self, 3 ретрая, 120s timeout, пагинация
- [ ] `SendTransactionToMagmaJob` — 3 ретрая, 30s timeout

### Controllers
- [ ] `Api/IvanStatementController` (`pending`, `ack`, `complete`)
- [ ] `Api/Gate/StatementRequestController` (`store`)
- [ ] `Admin/StatementTransactionController`
      — `index` (фильтры: провайдер, счёт, direction, дата, sent/unsent)
      — `send` — одна транзакция вручную
      — `bulkSend` — несколько сразу

### Middleware
- Новый middleware не создаётся
- Используется существующий `CheckGateAccessKey` — он читает `Access-Token` и кладёт `Client` в request
- Для Ивана создаётся запись в таблице `clients` как обычный клиент

### Migration
- [ ] Добавить колонку `type ENUM('magma', 'ivan') DEFAULT 'magma'` в таблицу `clients`
- Проверка типа — в контроллере, не в middleware:
  ```php
  abort_if($request->attributes->get('client')->type !== 'ivan', 403);
  ```

### Routes
- Новый файл роутов не создаётся
- Всё добавляется в существующий `routes/api_gate.php`:
  ```php
  Route::middleware([CheckGateAccessKey::class])->group(function () {
      Route::post('payments/request', ...);        // уже есть
      Route::post('statements/request', ...);      // новый — Magma
      Route::prefix('ivan')->group(function () {
          Route::get('statements/pending', ...);   // новый — Иван
          Route::post('statements/{id}/ack', ...); // новый — Иван
          Route::post('statements/{id}/complete', ...); // новый — Иван
      });
  });
  ```
- [ ] `routes/admin.php` — добавить statement transactions + send actions

### Console Commands
- [ ] `ResetStuckStatementRequestsCommand`
      — statement_requests WHERE source=ivan AND status=processing AND updated_at < now()-10min
      — сбросить в new (с счётчиком попыток, после 3 → failed)
      — в scheduler: каждые 5 минут

### Admin UI
- [ ] `ProviderAccount` index + edit — счета создаются автоматически при первом запросе,
      в админке можно редактировать label и is_active
- [ ] `StatementRequest` index (список запросов с фильтрами)
- [ ] `StatementTransaction` index + кнопки "Отправить в Магму" (одна / bulk)

---

## 10. Нюансы и edge cases

**firstOrCreate provider_accounts**
- При каждом запросе от Магмы: `firstOrCreate` по `(client_id, provider, external_id, currency)`
- Если счёт новый — создаётся автоматически, `source` определяется по `config('providers.ivan')`
- Риск опечатки в номере счёта → создаст лишнюю запись. Митигация: валидация формата на входе
  (UUID для IBANQ, числовой счёт для российских банков)

**Дедупликация транзакций**
- `UNIQUE(provider_account_id, external_transaction_id)` на уровне БД
- `INSERT IGNORE` — дубль просто пропускается, не ошибка
- Один и тот же период в двух разных запросах → транзакции не задублируются

**Двойной ack у Ивана**
- `ack` делает `SELECT FOR UPDATE` в транзакции
- Второй параллельный ack → 409

**Зависший запрос у Ивана**
- status=processing > 10 минут → `ResetStuckStatementRequestsCommand` сбрасывает в new
- Счётчик `attempts`: после 3 сбросов → автоматически в failed

**Идемпотентность complete**
- Если Иван случайно отправил результат дважды → проверять статус, если completed → 200 без действий

**sent_to_magma_at — защита от двойной отправки**
- Перед отправкой: `WHERE id = ? AND sent_to_magma_at IS NULL`
- Обновление в той же транзакции что и вебхук

**Платежи через Ивана (следующий этап)**
- Та же схема: `GET /api/ivan/payments/pending`, `ack`, `complete`
- `payments` таблица уже имеет статусы — добавить `PROCESSING_IVAN`
- `SyncPaymentStatusesCommand` НЕ трогает платежи в статусе `PROCESSING_IVAN`

---

## 11. Открытые вопросы перед стартом

1. **Формат webhook к Магме для транзакций** — данные одной транзакции в теле или только уведомление + отдельный GET?
2. **`external_transaction_id` для российских банков** — согласовать с Иваном (doc_number+date, bank_ref или другой)
3. **Narvi выписки** — есть API или нет?
4. **FCB выписки** — ждём документацию
5. **Какие российские банки** у Ивана сейчас готовы? (заполнить `config/providers.php`)
6. **Хранение ключа Ивана** — ENV или таблица в БД?
7. **auto_send_to_magma по умолчанию** — предлагается `false` (безопаснее)
