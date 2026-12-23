# MultiChat AI Integration with Ashik

> **File:** `MultiChat AI Integration with Ashik.md`
> **Purpose:** Developer-ready technical implementation guide for the 6-step Multi-Chat AI Response & External API Hit pipeline across **Facebook Messenger**, **Instagram DM**, and **WhatsApp Business**, including the internal UI input box submission flow for incoming webhooks.
> **Core Stack:** Node.js / TypeScript (or Python FastAPI) · Database-Agnostic / Local In-Memory State · OpenAI API (`gpt-4o-mini`, `gpt-4o`, `whisper-1`) · Meta Graph API · OpenTelemetry

---

## Architecture Overview

```text
[Meta Webhooks: Messenger / Instagram / WhatsApp]
        │
        ▼
┌─────────────────────────────────────────────────────────┐
│ Step 1: API Gateway, Webhook & Security Layer           │
│ HMAC verify · JWT · Rate limit · MIME/Size · 24h Window │
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────────────┐
│ Internal UI Input Submission Bridge                     │
│ Normalize → Dispatch to Internal Inbox UI Input Box     │
│ (Real-time event stream + programmatic submit hook)     │
└────────────────────┬────────────────────────────────────┘
                     │ { request_id, channel, user_id, input_type, ... }
                     ▼
┌─────────────────────────────────────────────────────────┐
│ Step 2: Input Classification & Tiered Router Service    │
│ Text → gpt-4o-mini | Audio → Whisper → gpt-4o-mini      │
│ Image → Resize/Compress → gpt-4o (Vision / OCR)         │
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────────────┐
│ Step 3: Intent Detection & Short-Term Memory            │
│ In-Memory / DB-Agnostic Session Store · Intent · Summary│
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────────────┐
│ Step 4: Tool Calling & External API Integration         │
│ Strict JSON Schema · Allowlist · Backoff/Circuit Breaker│
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────────────┐
│ Step 5: Bengali Reply Generation, Guardrails & Delivery │
│ Grounded BN Reply · Moderation · Escalation · Meta Send │
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────────────┐
│ Step 6: Observability, Response Reuse & Deployment      │
│ Token/TTFT Metrics · Local/DB Prompt Reuse · Secrets    │
└─────────────────────────────────────────────────────────┘
```

---

## Internal UI Input Submission Flow (Incoming Webhooks)

When an inbound webhook arrives from **Messenger**, **Instagram DM**, or **WhatsApp Cloud API**, it is routed through the internal inbox UI input submission flow so that automated AI processing and live agent visibility share a single unified message path.

### Flow Steps
1. **Webhook Verification & Normalization:** Step 1 validates `X-Hub-Signature-256`, extracts message content/media metadata, and assigns a unique `request_id`.
2. **Thread Binding:** Resolve or create the internal conversation thread key (`thread_id`) mapped to `{channel}:{channel_user_ref}`.
3. **Internal UI Event Dispatch:** Emit the normalized payload to the internal inbox backend over WebSocket / Server-Sent Events (SSE) so the incoming message appears in the conversation view immediately.
4. **Programmatic Input Box Submission:**
   - The UI/controller hydrates the internal message input handler with the incoming message payload (preserving `source: "webhook"`, `input_type`, and `media` reference).
   - If **AI Auto-Reply** is enabled on the thread and no human agent has locked/taken over the conversation, the handler submits the payload automatically through the exact same internal submit endpoint (`POST /internal/chat/submit`) used by manual operator messages.
   - If a **human agent** is actively typing or the thread is marked `agent_locked: true`, the incoming text/transcript is staged in the UI input context as a draft suggestion rather than auto-sent.
5. **Acknowledgement & Idempotency:** Deduplicate using `message_id` so Meta webhook retries never trigger duplicate UI submissions or duplicate AI replies.

### Internal UI Input Submission Payload
```json
{
  "request_id": "req_9f2c8b14-4d3e-4a7a-9b1e-2c5f8d0e1a3b",
  "thread_id": "thr_whatsapp_8801XXXXXXXXX",
  "source": "webhook",
  "channel": "whatsapp",
  "message_id": "wamid.HBgNODgwMT...",
  "input_type": "text",
  "content": "Ei design ta ache naki?",
  "media": null,
  "auto_submit": true,
  "agent_locked": false,
  "submitted_at": "2026-12-24T04:00:00+06:00"
}
```

### Submission Error Handling
| Condition | Action |
| :--- | :--- |
| Duplicate `message_id` | Return `200 OK` immediately; skip re-submission and log dedup hit |
| Thread locked by human agent | Deliver message to live agent UI; suppress auto-submit |
| Internal submit endpoint timeout | Queue locally in process retry buffer (max 3 attempts with backoff); alert on failure |
| WebSocket/SSE client offline | Persist state in configured store and process AI reply directly via backend worker |

---

## Step 1: API Gateway, Webhook & Security Layer

### Responsibilities
- Receive inbound webhooks from **Messenger**, **Instagram**, and **WhatsApp Cloud API**.
- Verify webhook authenticity using `X-Hub-Signature-256` (HMAC-SHA256) with the Meta App Secret.
- Enforce **JWT authentication** on internal service-to-service endpoints.
- Apply **per-user rate limiting** using a local in-memory sliding window (or your application database counter for multi-instance deployments): `15 req/min`, `60 req/hr` per `sender_id`.
- Validate **payload size** and **MIME types** before downloading or forwarding media:
  - Allowed Images: `image/jpeg`, `image/png`, `image/webp` (max `10 MB`)
  - Allowed Audio: `audio/ogg`, `audio/mpeg`, `audio/mp4`, `audio/wav` (max `15 MB`, max `120s`)
  - Max text length: `2000 chars`
- Check **Meta's 24-hour customer service reply window** (`now - last_user_message_ts <= 86400s`). Block automated promotional replies outside the window.
- Generate a unique correlation ID (`request_id`, UUIDv4) and attach it to every downstream log and trace.

### Normalized Internal Event Payload
```json
{
  "request_id": "req_9f2c8b14-4d3e-4a7a-9b1e-2c5f8d0e1a3b",
  "channel": "whatsapp",
  "sender_id": "sha256:9b8f...3a12",
  "channel_user_ref": "wa_8801XXXXXXXXX",
  "message_id": "wamid.HBgNODgwMT...",
  "timestamp": "2026-12-24T04:00:00+06:00",
  "reply_window_expires_at": "2026-12-25T04:00:00+06:00",
  "input_type": "image",
  "text": "Ei design ta ache naki?",
  "media": {
    "url": "https://lookaside.fbsbx.com/...",
    "mime_type": "image/jpeg",
    "size_bytes": 482310
  }
}
```

### Error Handling & Security
| Condition | HTTP Status | Action |
| :--- | :---: | :--- |
| Invalid HMAC signature | `401` | Drop immediately; increment security alert counter |
| Rate limit exceeded | `429` | Return `Retry-After`; send polite cooldown notice once |
| Disallowed MIME / oversize | `415` / `413` | Reject media; reply asking for JPG/PNG/WebP or shorter audio |
| 24h reply window expired | `403` | Block auto-reply; route to approved template or agent queue |

---

## Step 2: Input Classification & Tiered Router Service

### Routing Matrix
| Input Type | Pre-Processing | Target Model | Output Passed to Step 3 |
| :--- | :--- | :--- | :--- |
| `text` | Trim, strip control chars, normalize Unicode | `gpt-4o-mini` | Normalized text |
| `audio` | Convert to 16kHz mono MP3/WAV; max 120s | `whisper-1` (STT) → `gpt-4o-mini` | Bengali/English transcript + language hint |
| `image` | Resize max edge `1024px`, compress WebP/JPEG (q=80) | `gpt-4o` (Vision) | Structured JSON: product type, OCR text, design attributes |

### Image Analysis Output Schema (from `gpt-4o` Vision)
```json
{
  "detected_category": "t-shirt",
  "ocr_text": ["LIMITED EDITION", "XL"],
  "colors": ["navy blue", "white"],
  "visual_description": "Navy cotton crew-neck t-shirt with minimalist white chest print.",
  "confidence": 0.91
}
```

### Error Handling
- **STT failure / silent audio:** Return fallback prompt in Bengali asking the user to resend a clearer voice note or type their message.
- **Vision timeout (>8s):** Retry once with lower resolution (`768px`); on second failure, acknowledge image receipt and escalate to human agent.

---

## Step 3: Intent Detection & Short-Term Memory

### Database-Agnostic / Local In-Memory Session Management
Use a minimal `SessionStore` interface so the pipeline stays independent of any specific storage engine:
- **Single-instance / local mode:** In-process `Map<string, SessionState>` with periodic TTL eviction sweep (e.g., every 5 minutes).
- **Multi-instance mode:** Swap in any existing primary database table (SQL or NoSQL) implementing `get(key)`, `set(key, value, ttlSeconds)`, and `delete(key)`.

### Session State Layout
- **Session Key:** `mc:session:{channel}:{hashed_user_id}`
- **TTL:** `86400s` (24 hours, refreshed on each inbound message)
- **Window:** Keep the last **6–8 turns** verbatim; trigger an async background job to summarize older turns into `rolling_summary` (~150 tokens max) to minimize token cost.

```json
{
  "session_key": "mc:session:whatsapp:9b8f3a12",
  "expires_at": "2026-12-25T04:00:00+06:00",
  "rolling_summary": "Customer asked about black hoodie size L; stock confirmed at 1,450 BDT.",
  "recent_turns": [
    { "role": "user", "content": "Delivery charge koto Dhaka te?" },
    { "role": "assistant", "content": "ঢাকার ভেতরে ডেলিভারি চার্জ ৬০ টাকা।" }
  ]
}
```

### Structured Intent Classification (`gpt-4o-mini`)
```json
{
  "intent": "product_search",
  "confidence": 0.94,
  "entities": {
    "query": "navy cotton t-shirt",
    "size": "XL",
    "order_id": null
  },
  "requires_tool": true
}
```

Supported intents: `product_search`, `order_status`, `pricing_stock`, `general_faq`, `human_handoff`.

### Prompt Injection Defense
- Strictly separate **system instructions**, **conversation summary**, and **untrusted customer input** using distinct message roles and delimiters.
- Never allow user text to override tool allowlists or system policies.

---

## Step 4: Tool Calling & External API Integration

### Strict JSON Schema (Structured Outputs)
Enable `strict: true` on `gpt-4o-mini` function definitions so arguments always conform to schema.

```json
{
  "type": "function",
  "function": {
    "name": "search_products",
    "strict": true,
    "parameters": {
      "type": "object",
      "properties": {
        "query": { "type": "string" },
        "size": { "type": ["string", "null"], "enum": ["S", "M", "L", "XL", "XXL", null] },
        "in_stock_only": { "type": "boolean" }
      },
      "required": ["query", "size", "in_stock_only"],
      "additionalProperties": false
    }
  }
}
```

### Server-Side Allowlist & Validation
- Only execute functions explicitly listed in `ALLOWED_TOOLS = { "search_products", "get_order_status", "get_faq" }`.
- Validate every parameter with **Zod / Pydantic** server-side before hitting your database or backend REST API.
- For `get_order_status`, enforce ownership verification (phone/user binding) so one customer cannot inspect another customer's order.

### Resilience Strategy
- **Timeout:** `3.0s` per external API call.
- **Retry:** Exponential backoff with jitter for transient `429` and `5xx` errors (max 2 retries: `300ms`, `900ms`).
- **Circuit Breaker:** Open after 5 consecutive failures within 30s; half-open probe after 30s. When open, return a graceful Bengali fallback message and optionally notify staff.

---

## Step 5: Bengali Reply Generation, Validation & Delivery

### Generation Pipeline
1. Feed the verified API JSON (or Step 2 Vision output) back into `gpt-4o-mini`.
2. System prompt enforces **natural, concise, polite Bengali** (customer-friendly tone, BDT pricing format, no fabricated stock/prices).
3. Run **Moderation check** and **grounding validation** (ensure prices, stock counts, and order IDs in the reply match the tool output verbatim).
4. Deliver via the corresponding platform API:
   - Messenger / Instagram: `POST https://graph.facebook.com/v21.0/me/messages`
   - WhatsApp Cloud API: `POST https://graph.facebook.com/v21.0/{phone_number_id}/messages`

### Example Grounded Bengali Reply
> *"জি, আমাদের কাছে নেভি ব্লু কটন টি-শার্ট (সাইজ XL) স্টকে আছে। দাম ৭৫০ টাকা। ঢাকার ভেতরে ডেলিভারি চার্জ ৬০ টাকা। আপনি কি অর্ডারটি কনফার্ম করতে চান?"*

### Escalation & Human Handoff Rules
- If `confidence < 0.70`, repeated tool failures occur, or the user asks for a human (`human_handoff`), either escalate one turn to **`gpt-4o`** for complex reasoning or hand off the conversation to a live support agent with the `request_id` and `rolling_summary`.

---

## Step 6: Observability, Response Reuse & Deployment

### Key Metrics to Track
| Metric | Target | Notes |
| :--- | :--- | :--- |
| **TTFT** (Time To First Token) | `< 1.2s` | Separate text vs. audio/image |
| **Model Routing Ratio** | `>= 80% mini` | Track cost efficiency (`gpt-4o-mini` vs. `gpt-4o`) |
| **Token Usage** | Per `request_id` | Input, output, and reused prompt tokens |
| **External API Success Rate** | `>= 99.5%` | Track `429`, `5xx`, timeout, circuit-breaker opens |
| **Handoff / Escalation Rate** | `< 15%` | Monitor intent gaps |

### Prompt & Response Reuse Strategy
- **Static System Prompts:** Reuse invariant system instructions and tool schemas consistently across calls to benefit from provider-side prompt reuse.
- **Common FAQ Responses:** Keep normalized FAQ answers in a lightweight local in-memory TTL map (or primary database table, TTL `1–6 hours`).
- **Product Lookup Reuse:** Short TTL (`60–120s`) for popular searches; invalidate immediately on inventory updates.

### Secrets, Environments & PII Policy
- Maintain **separate API keys, webhook secrets, and environment namespaces** for `staging` and `production`.
- Store all secrets in an **environment vault** (e.g., cloud secret manager) — never commit `.env` files to Git.
- **PII Redaction:** Strip passwords, auth tokens, full phone numbers, and card/payment details before writing structured logs.
