# Changelog

## 2.6.0 — 2027-01-01

- **Migration required for partner MCP.** Configure a dedicated MCP key with `Client::forMcp()`. The REST key no longer works on `/mcp`. REST applications keep their existing API key. The public demo stays anonymous.
- A missing key fails before transport. A rejected MCP call never falls back to REST credentials.
- Document the LIVE tool limits and TEST-only member operations. The SDK covers 92 of 93 operations in API 2.5.0. Use a standard MCP client for the independent, anonymous playground.

## 2.5.0 — 2026-12-30

- Cover the same 92 HTTP operations in API 2.5.0. Existing calls keep their defaults.
- Add an optional per-request playback declaration on both feeds and incoming likes. Preserve explicit false and omit unknown support.
- Support Pereval photo proofs and explicit confirmation for setting and removing rules. Expose the source of the overall mark separately from the visible photo indexes.
- Keep owner-only cover advice separate from moderation. Ignore malformed suggestions and preserve all four cover reasons in signed rejection events.

## 2.4.0 — 2026-12-29

- Cover all 92 HTTP operations in API 2.4.0, including reading and replacing member reaction settings and sending and resolving paid superlikes.
- Support world searches across selected countries and audience rules for the owner's country and country comparisons.
- Preserve explicit false settings, expose per-card permissions and allow required note visibility. Validate paid receipts and keep spending credentials off ordinary likes.
- Reject the removed nonempty feed filter `intent` before sending. Use attribute feed conditions instead. Profile badges (`intents`) are unchanged.

## 2.3.0 — 2026-12-28

- Cover all 88 HTTP operations in API 2.3.0. Add catalogs, answers, mappings, attribute search, partner and member audience rules, exchange settings and reaction receipts.
- Add member summaries, status and counters, individual incoming likes, match details and photo review requests.
- Support optional gender preferences, feature discovery, page queries, guarded removal, partial passes, image sizes and profile details on undo.
- Add a sandbox example and regression tests for request paths, explicit false values and stale revisions. Existing v2 calls remain available.
- Preserve guarded deletion headers and structured error fields for explicit member recovery.

## 2.0.0

- Use Partner API 2.0.0 and the `/v2/` REST namespace.
- Support local identifiers and updated member, moderation and messaging operations.

## 1.1.1

- Preserve the 15 MiB limit on JSON responses while allowing up to 21 MiB for media.

## 1.1.0 — 2026-12-14

- Cover all 53 operations in Partner API 1.3.0.
- Add integration settings, directional chat capabilities, chat attachments, replies and message likes, reviewed profile videos and anonymous MCP demo calls.

## 1.0.0

- Support all 30 core and nine optional commerce operations in protocol 1.0.1.
- Provide cURL, PSR-18 and Symfony transports, middleware and optional PSR-3 logging.
- Include signed webhook parsing, polling, authenticated photos and messaging examples.
