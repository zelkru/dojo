# bkd frontend

Next.js App Router frontend, wired to the API in `apps/api` for authentication, back-office,
availability, public booking and customer tracking.

## Running

See the [root README](../../README.md) for environment setup, migrations and the superadmin
bootstrap. To run only the frontend on the host, from the repo root:

```bash
corepack enable
pnpm install --frozen-lockfile
pnpm --filter @bkd/frontend dev
```

It serves `http://localhost:3000`. If the API is not on `http://localhost:8000`, set
`NEXT_PUBLIC_API_BASE_URL` in `apps/frontend/.env.local`.

## Production

See [docs/deployment.md](../../docs/deployment.md). The image is built from `Dockerfile`
(multi-stage, Next.js `standalone`). `NEXT_PUBLIC_*` variables are baked into the bundle **at build
time**, not at runtime.

## Key structure

- `app/`: App Router routes (public, business owner, superadmin).
- `components/ui/`: shadcn/ui primitives.
- `components/admin/`, `components/booking/`, `components/marketing/`: screens per domain.
- `lib/endpoints.ts`: map of API endpoints.
- `lib/api.ts`: HTTP client.
- `lib/resource.ts`: `useResource`/`useResourceOne` hooks with loading, retry and error states.
- `hooks/useAuth.ts`: session rehydration via `GET /auth/me`.
- `types/`: TypeScript contracts aligned with the API schemas.

## Routes

- **Public**: `/`, `/track`, `/book/[slug]/*`
- **Business owner**: `/login`, `/register`, `/verify-email`, `/forgot-password`,
  `/reset-password`, `/dashboard`, `/services`, `/service-categories`, `/locations`,
  `/business-hours`, `/availability`, `/bookings`, `/customers`, `/reports`, `/settings/business`
- **Superadmin**: `/admin/login`, `/admin/tenants`, `/admin/tenants/[id]`
