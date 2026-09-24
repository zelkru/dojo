# tix

Web app for selling event tickets, with role-based access, availability tracking and purchases that
lock the event row to avoid overselling.

## Features

- Registration and login with two roles, `USUARIO` and `ADMIN`.
- Public event list and detail; signed-in users buy tickets and see their purchases.
- Admin panel: manage events and users, and review all purchases.
- Purchases run in a transaction with a pessimistic row lock on the event
  (`EventoServiceImpl.comprarBoletos()`).

## Stack

Java 21, Spring Boot 3.4 (MVC, Data JPA, Security), Thymeleaf, Bootstrap 5.3, MySQL 8.

## Run

Requires JDK 21, Maven and MySQL 8.

1. Create the database. Hibernate creates the tables on startup.

   ```sql
   CREATE DATABASE sistema_boletos;
   ```

2. Copy the env file and set your database credentials:

   ```sh
   cp .env.example .env
   ```

3. Start the app:

   ```sh
   mvn spring-boot:run
   ```

Open `http://localhost:8080`. On first start the app creates an administrator,
`admin@admin.com` / `admin123`. Change that password before exposing the app.

## Tests

```sh
mvn test
```

The tests need the MySQL database above and Google Chrome (the Selenium tests run it headless).
TC-13 makes two browsers buy the last ticket, and `CompraConcurrenteServicioTest` starts 20
purchases at once against the service to check that the event is never oversold.

## Layout

```
src/main/java/dev/zelkru/tix/
  config/           security and shared view data
  controller/       HTTP handlers
  model/            entities (Usuario, Evento, Compra)
  model/servicio/   services
  repository/       JPA repositories
  TixApplication.java
```

## License

MIT, see [LICENSE](LICENSE).
