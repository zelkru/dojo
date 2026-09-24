# rbac

Online store (TechShop in the UI): catalogue, cart, invoicing and a UI in four languages. Which role can open each route is read from the `ruta` table at startup. Spring Boot, Spring Security, Thymeleaf, MySQL, Firebase Storage.

## Run

Needs JDK 21, MySQL 8 and a Firebase service account.

1. Load `src/main/resources/creaTablas.sql`.
2. Copy `.env.example` to `.env` and fill it in.
3. `mvn spring-boot:run`, then open <http://localhost> (port 80).

Demo users: `usuario1` / `123` (admin), `usuario2` / `456` (seller), `usuario3` / `789` (customer).
