# bkd

Multi-tenant appointment booking platform: a pnpm monorepo with a NestJS/Fastify API, a Next.js
frontend and PostgreSQL 17 through Prisma.

## Features

- **Public**: landing page, multi-step booking flow (`/book/[slug]`) and booking tracking (`/track`).
- **Business owner**: services and categories, locations, business hours and slot generation,
  customers, bookings, reports and business settings.
- **Superadmin**: tenant management (`/admin/tenants`).

## Layout

- `apps/api`: NestJS on Fastify, Prisma, Vitest. See [its README](apps/api/README.md).
- `apps/frontend`: Next.js App Router, Tailwind, Vitest. See [its README](apps/frontend/README.md).
- `e2e`: Playwright tests.

## Getting started

Requires Docker with Compose, Node.js 22.14+ and pnpm 10.34.5 (through Corepack). Migrations and the
superadmin bootstrap run from the host; the containers do not run them.

```bash
cp .env.example .env     # then replace every REPLACE_... value
set -a && . ./.env && set +a
corepack enable
pnpm install --frozen-lockfile
pnpm infra:up            # starts PostgreSQL only
pnpm db:generate && pnpm db:migrate:deploy
printf '%s' "$INITIAL_PASSWORD" | pnpm admin:bootstrap
```

The database starts empty: the bootstrap creates only the superadmin, from the
`BOOTSTRAP_SUPERADMIN_*` variables. The initial password needs at least 16 characters with upper
case, lower case and a digit. Take it from your secret manager; never put it in an argument, a file
or shell history.

Then run the whole stack in containers:

```bash
docker compose up --build
```

The containers run with `NODE_ENV=production`, so the API requires SMTP settings
(`MAIL_TRANSPORT=smtp`). Alternatively run the apps on the host (`MAIL_TRANSPORT=disabled` works
without an SMTP server), each in its own shell with `.env` loaded:

```bash
PORT=8000 pnpm --filter @bkd/api start:dev
pnpm --filter @bkd/frontend dev
```

Frontend at `http://localhost:3000`, API at `http://localhost:8000/api/v1`.

## Quality gate

```bash
pnpm quality    # OpenAPI contract check, lint, typecheck, coverage tests, build
pnpm test:e2e   # Playwright
```

## Docs

- [Architecture decision record](docs/adr/0001-postgresql-prisma-api.md)
- [Local development](docs/development.md)
- [Deployment](docs/deployment.md)
- [Migration runbook](docs/postgresql-migration-runbook.md)
- [Security model](docs/security.md)
- [QA approach](docs/qa.md)
- [MVP blueprint](docs/production-mvp-blueprint.md)

## License

See [LICENSE](LICENSE).
