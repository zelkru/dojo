# TechnoCR: aplicación cliente

Aplicación web (Java 25, Spring Boot, Thymeleaf) que llama a la lógica PL/SQL de la carpeta `sql`. Se conecta siempre como `TECHNO_APP`.

Instalación, inicio y usuarios de prueba: [LEEME](../docs/LEEME.md).

Sin `iniciar.cmd`, desde PowerShell: `.\scripts\iniciar.ps1 -Wallet C:\ruta\wallet.zip`. La configuración opcional va en `.env` (ver `.env.example`).

## Pruebas automatizadas

Las pruebas de integridad, consistencia, atomicidad y aislamiento (`src/test`) toman la conexión de las variables `DB_URL` y `DB_PASSWORD` y se ejecutan con `.\mvnw.cmd test`. Escriben datos: úselas solo en una base de desarrollo.
