# lse

House rental register: list houses, look up a price over Ajax and assign a tenant. PHP (MVC), MySQL stored procedures.

The list shows only houses priced from 115,000 to 180,000 colones; the rental form offers every free house.

## Run

```bash
docker compose up --build -d
```

Open <http://localhost:8080/lse/>. To change ports or the password, copy `.env.example` to `.env`.
