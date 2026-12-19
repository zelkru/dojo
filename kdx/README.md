# kdx

Invoicing and inventory with a kardex for a computer store (TechnoCR in the UI). The business logic lives in Oracle PL/SQL; a Spring Boot client only calls it.

## Run

Needs an Oracle Autonomous Database, its wallet and Java 25.

1. Run the scripts in `sql/` in order, each with the account named in its first line.
2. Copy the wallet `.zip` into `app/` and start `app/iniciar.cmd`.

Full steps and demo credentials (Spanish): [docs/LEEME.md](docs/LEEME.md).
