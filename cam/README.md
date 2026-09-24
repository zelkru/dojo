# cam

Succulent catalogue (Vivero de Suculentas in the UI): public list of active plants and a CRUD with image uploads. Spring Boot, Thymeleaf, JPA, MySQL, Firebase Storage.

## Run

Needs JDK 21, MySQL 8 and a Firebase service account.

1. Load `src/main/resources/suc.sql`.
2. Copy `.env.example` to `.env` and fill it in (the script creates `usuario_suc` with password `la_Clave`).
3. `mvn spring-boot:run`, then open <http://localhost:91>.
