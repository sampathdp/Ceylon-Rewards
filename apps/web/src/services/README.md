# services

One module per API resource (`partners.service.ts`, `offers.service.ts`, ...). A service
wraps `apiFetch` from `@/lib/api`, takes plain arguments and returns typed data. It contains
no UI and no business rules. Pages (Server Components) and hooks call services; components
never call `fetch` directly.
