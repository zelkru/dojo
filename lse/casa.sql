-- Base de datos y tabla
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS casa CHARACTER SET utf8mb4;
USE casa;

CREATE TABLE IF NOT EXISTS CasasSistema (
    IdCasa BIGINT NOT NULL AUTO_INCREMENT,
    DescripcionCasa VARCHAR(30) NOT NULL,
    PrecioCasa DECIMAL(10,2) NOT NULL,
    UsuarioAlquiler VARCHAR(30) NULL,
    FechaAlquiler DATETIME NULL,
    PRIMARY KEY (IdCasa)
) ENGINE = InnoDB DEFAULT CHARACTER SET = utf8mb4;

-- Carga inicial de casas
INSERT INTO CasasSistema (DescripcionCasa, PrecioCasa, UsuarioAlquiler, FechaAlquiler)
SELECT Inicial.DescripcionCasa, Inicial.PrecioCasa, NULL, NULL
FROM (
    SELECT 'Casa en San José' AS DescripcionCasa, 190000 AS PrecioCasa
    UNION ALL SELECT 'Casa en Alajuela', 145000
    UNION ALL SELECT 'Casa en Cartago', 115000
    UNION ALL SELECT 'Casa en Heredia', 122000
    UNION ALL SELECT 'Casa en Guanacaste', 105000
) AS Inicial
WHERE NOT EXISTS (SELECT 1 FROM CasasSistema);

-- Procedimientos almacenados
DELIMITER $$

DROP PROCEDURE IF EXISTS spConsultarCasas$$
CREATE PROCEDURE spConsultarCasas()
BEGIN
    SELECT IdCasa, DescripcionCasa, PrecioCasa, UsuarioAlquiler,
           CASE
               WHEN UsuarioAlquiler IS NULL AND FechaAlquiler IS NULL THEN 'Disponible'
               ELSE 'Reservada'
           END AS Estado,
           FechaAlquiler
    FROM CasasSistema
    WHERE PrecioCasa BETWEEN 115000 AND 180000
    ORDER BY Estado, IdCasa;
END$$

DROP PROCEDURE IF EXISTS spConsultarCasasDisponibles$$
CREATE PROCEDURE spConsultarCasasDisponibles()
BEGIN
    SELECT IdCasa, DescripcionCasa
    FROM CasasSistema
    WHERE UsuarioAlquiler IS NULL AND FechaAlquiler IS NULL
    ORDER BY IdCasa;
END$$

DROP PROCEDURE IF EXISTS spConsultarPrecioCasa$$
CREATE PROCEDURE spConsultarPrecioCasa(IN pIdCasa BIGINT)
BEGIN
    SELECT PrecioCasa
    FROM CasasSistema
    WHERE IdCasa = pIdCasa;
END$$

DROP PROCEDURE IF EXISTS spAlquilarCasa$$
CREATE PROCEDURE spAlquilarCasa(IN pIdCasa BIGINT, IN pUsuarioAlquiler VARCHAR(30))
BEGIN
    IF pUsuarioAlquiler IS NULL OR pUsuarioAlquiler NOT REGEXP '[^[:space:]]' THEN
        SELECT 'USUARIO_INVALIDO' AS Resultado;
    ELSE
        UPDATE CasasSistema
        SET UsuarioAlquiler = TRIM(pUsuarioAlquiler), FechaAlquiler = NOW()
        WHERE IdCasa = pIdCasa
          AND UsuarioAlquiler IS NULL
          AND FechaAlquiler IS NULL;

        IF ROW_COUNT() = 1 THEN
            SELECT 'ALQUILADA' AS Resultado;
        ELSEIF EXISTS (SELECT 1 FROM CasasSistema WHERE IdCasa = pIdCasa) THEN
            SELECT 'CASA_RESERVADA' AS Resultado;
        ELSE
            SELECT 'CASA_INEXISTENTE' AS Resultado;
        END IF;
    END IF;
END$$

DELIMITER ;
