# rx

Clinic scheduling (CitaMed in the UI): patients book appointments, doctors run their agenda, admins manage doctors, patients and specialties and export PDF reports. Appointment status changes are emailed. Spring Boot, Spring Security, Thymeleaf, MySQL.

## Run

Needs JDK 21 and MySQL 8.

1. Load `src/main/resources/citamed.sql`.
2. Optionally copy `.env.example` to `.env`.
3. `mvn spring-boot:run`, then open <http://localhost:91>.

Demo users (password `123`): `admin@citamed.com`, `paciente@citamed.com`, `doctor1@citamed.com`.
