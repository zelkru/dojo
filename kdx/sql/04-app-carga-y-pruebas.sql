-- TECHNO_APP
SET SERVEROUTPUT ON

-- Existencia inicial: 4 compras del bodeguero (usuario 3)
DECLARE
  v_id NUMBER;
BEGIN
  TECHNO_DEV.sp_crear_compra(3, 1, 'FP-2026-001', v_id);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 1, 20, 79350);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 2, 6, 122500);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 3, 20, 88750);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 4, 3, 205200);
  TECHNO_DEV.sp_cerrar_compra(v_id);
  DBMS_OUTPUT.PUT_LINE('Compra FP-2026-001 registrada');
  TECHNO_DEV.sp_crear_compra(3, 2, 'FP-2026-002', v_id);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 5, 20, 21760);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 6, 20, 67620);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 7, 20, 12600);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 8, 20, 26980);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 9, 20, 44640);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 10, 20, 35360);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 11, 20, 19320);
  TECHNO_DEV.sp_cerrar_compra(v_id);
  DBMS_OUTPUT.PUT_LINE('Compra FP-2026-002 registrada');
  TECHNO_DEV.sp_crear_compra(3, 3, 'FP-2026-003', v_id);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 12, 6, 164500);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 13, 6, 140580);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 14, 3, 277200);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 15, 20, 19720);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 16, 20, 13460);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 17, 20, 68600);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 18, 20, 17040);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 19, 20, 15120);
  TECHNO_DEV.sp_cerrar_compra(v_id);
  DBMS_OUTPUT.PUT_LINE('Compra FP-2026-003 registrada');
  TECHNO_DEV.sp_crear_compra(3, 4, 'FP-2026-004', v_id);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 20, 20, 32640);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 21, 20, 11390);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 22, 3, 50400);
  TECHNO_DEV.sp_agregar_linea_compra(v_id, 23, 6, 39760);
  TECHNO_DEV.sp_cerrar_compra(v_id);
  DBMS_OUTPUT.PUT_LINE('Compra FP-2026-004 registrada');
END;
/

-- PRUEBA DE CONSISTENCIA
-- Existencia antes de vender
SELECT ID_PRODUCTO, CODIGO, EXISTENCIA FROM TECHNO_OWN.V_PRODUCTO WHERE ID_PRODUCTO IN (1, 5) ORDER BY 1;

-- Factura de contado: producto 1 x2 y producto 5 x3 con 5 % de descuento
DECLARE
  v_id NUMBER;
BEGIN
  TECHNO_DEV.sp_crear_factura(2, 1, 0, v_id);
  TECHNO_DEV.sp_agregar_linea(2, v_id, 1, 2);
  TECHNO_DEV.sp_agregar_linea(2, v_id, 5, 3, 5);
  TECHNO_DEV.sp_cerrar_factura(v_id, 'EFECTIVO', NULL);
  DBMS_OUTPUT.PUT_LINE('Factura emitida, ID ' || v_id);
END;
/

-- Total, pago y saldo de la factura
SELECT NUMERO_FACTURA, CLIENTE, ESTADO, SUBTOTAL, DESCUENTO, IMPUESTO, TOTAL, PAGADO, SALDO, ESTADO_PAGO
  FROM TECHNO_OWN.V_FACTURA_TOTALES WHERE ID_FACTURA = (SELECT MAX(ID_FACTURA) FROM TECHNO_OWN.V_FACTURA_TOTALES);

-- Existencia despues de vender y movimientos de kardex de la factura
SELECT ID_PRODUCTO, CODIGO, EXISTENCIA FROM TECHNO_OWN.V_PRODUCTO WHERE ID_PRODUCTO IN (1, 5) ORDER BY 1;
SELECT ID_PRODUCTO, TIPO, CANTIDAD, SALDO_CORRIDO, ID_FACTURA
  FROM TECHNO_OWN.V_KARDEX WHERE ID_FACTURA = (SELECT MAX(ID_FACTURA) FROM TECHNO_OWN.V_FACTURA_TOTALES) ORDER BY ID_MOVIMIENTO;

-- Factura a credito y abono parcial
DECLARE
  v_id NUMBER;
BEGIN
  TECHNO_DEV.sp_crear_factura(2, 4, 30, v_id);
  TECHNO_DEV.sp_agregar_linea(2, v_id, 14, 2);
  TECHNO_DEV.sp_cerrar_factura(v_id, NULL, NULL);
  TECHNO_DEV.sp_registrar_pago(2, v_id, 100000, 'SINPE', 'ABONO-1');
  DBMS_OUTPUT.PUT_LINE('Factura a credito emitida, ID ' || v_id || ', abono registrado');
END;
/
SELECT NUMERO_FACTURA, TOTAL, PAGADO, SALDO, ESTADO_PAGO
  FROM TECHNO_OWN.V_FACTURA_TOTALES WHERE ID_FACTURA = (SELECT MAX(ID_FACTURA) FROM TECHNO_OWN.V_FACTURA_TOTALES);
SELECT NOMBRE, LIMITE_CREDITO, SALDO_PENDIENTE, CREDITO_DISPONIBLE FROM TECHNO_OWN.V_SALDO_CLIENTE WHERE ID_CLIENTE = 4;

-- Verificaciones globales (todas deben dar 0)
SELECT COUNT(*) AS PRODUCTOS_CON_DIFERENCIA_EN_KARDEX FROM (
  SELECT p.ID_PRODUCTO FROM TECHNO_OWN.V_PRODUCTO p
   WHERE p.EXISTENCIA <> NVL((SELECT SUM(k.CANTIDAD) FROM TECHNO_OWN.V_KARDEX k WHERE k.ID_PRODUCTO = p.ID_PRODUCTO), 0));
SELECT COUNT(*) AS CONTADO_CON_SALDO FROM TECHNO_OWN.V_FACTURA_TOTALES WHERE ESTADO = 'EMITIDA' AND DIAS_CREDITO = 0 AND SALDO <> 0;
SELECT COUNT(*) AS FACTURAS_SOBREPAGADAS FROM TECHNO_OWN.V_FACTURA_TOTALES WHERE ESTADO = 'EMITIDA' AND PAGADO > TOTAL;
SELECT COUNT(*) AS CLIENTES_SOBRE_SU_LIMITE FROM TECHNO_OWN.V_SALDO_CLIENTE WHERE CREDITO_DISPONIBLE < 0;

-- PRUEBA DE ATOMICIDAD
-- Estado antes: cantidad de facturas, existencia del producto 1 y ultimo movimiento de kardex
SELECT (SELECT COUNT(*) FROM TECHNO_OWN.V_FACTURA_TOTALES) AS FACTURAS,
       (SELECT EXISTENCIA FROM TECHNO_OWN.V_PRODUCTO WHERE ID_PRODUCTO = 1) AS EXISTENCIA_P1,
       (SELECT MAX(ID_MOVIMIENTO) FROM TECHNO_OWN.V_KARDEX) AS ULTIMO_MOVIMIENTO
  FROM DUAL;

-- Factura de 2 lineas: la primera es valida y la segunda pide mas de lo que hay
DECLARE
  v_id NUMBER;
BEGIN
  TECHNO_DEV.sp_crear_factura(2, 1, 0, v_id);
  TECHNO_DEV.sp_agregar_linea(2, v_id, 1, 1);
  TECHNO_DEV.sp_agregar_linea(2, v_id, 4, 999);
  TECHNO_DEV.sp_cerrar_factura(v_id, 'EFECTIVO', NULL);
EXCEPTION
  WHEN OTHERS THEN
    ROLLBACK;
    DBMS_OUTPUT.PUT_LINE('Rechazada, se deshace todo: ' || SQLERRM);
END;
/

-- Estado despues: igual al de antes (no queda encabezado, linea, pago ni movimiento a medias)
SELECT (SELECT COUNT(*) FROM TECHNO_OWN.V_FACTURA_TOTALES) AS FACTURAS,
       (SELECT EXISTENCIA FROM TECHNO_OWN.V_PRODUCTO WHERE ID_PRODUCTO = 1) AS EXISTENCIA_P1,
       (SELECT MAX(ID_MOVIMIENTO) FROM TECHNO_OWN.V_KARDEX) AS ULTIMO_MOVIMIENTO
  FROM DUAL;

-- PRUEBA DE CURSORES
VARIABLE rc REFCURSOR

-- Ventas por periodo
EXEC :rc := TECHNO_DEV.fn_ventas_periodo(TRUNC(SYSDATE) - 1, TRUNC(SYSDATE) + 1)
PRINT rc

-- Productos mas vendidos
EXEC :rc := TECHNO_DEV.fn_mas_vendidos(TRUNC(SYSDATE) - 1, TRUNC(SYSDATE) + 1)
PRINT rc

-- Cuentas por cobrar vencidas
EXEC :rc := TECHNO_DEV.fn_cxc_vencidas(TRUNC(SYSDATE) + 45)
PRINT rc

-- Mismo reporte con cursor explicito (OPEN, FETCH, CLOSE)
EXEC TECHNO_DEV.sp_imprimir_cxc_vencidas(TRUNC(SYSDATE) + 45)

-- Kardex del producto 1
EXEC :rc := TECHNO_DEV.fn_kardex_producto(1)
PRINT rc

-- PRUEBA DE SEGURIDAD: el usuario final no accede a las tablas del dueno
BEGIN
  EXECUTE IMMEDIATE 'SELECT COUNT(*) FROM TECHNO_OWN.PRODUCTO_TB';
  DBMS_OUTPUT.PUT_LINE('NO RECHAZADO: leer una tabla');
EXCEPTION
  WHEN OTHERS THEN
    DBMS_OUTPUT.PUT_LINE('Rechazado (leer una tabla): ' || SQLERRM);
END;
/

BEGIN
  EXECUTE IMMEDIATE 'DELETE FROM TECHNO_OWN.PRODUCTO_TB';
  DBMS_OUTPUT.PUT_LINE('NO RECHAZADO: borrar una tabla');
EXCEPTION
  WHEN OTHERS THEN
    DBMS_OUTPUT.PUT_LINE('Rechazado (borrar una tabla): ' || SQLERRM);
END;
/

-- Las vistas si se pueden leer
SELECT COUNT(*) AS PRODUCTOS_EN_LA_VISTA FROM TECHNO_OWN.V_PRODUCTO;

-- PRUEBA DE AISLAMIENTO (dos pestanas de SQL Developer; copiar cada bloque en su pestana)
-- Pestana A, conectada como TECHNO_OWN: bloquea la fila del producto 17 sin confirmar
--   UPDATE PRODUCTO_TB SET STOCK_MINIMO = STOCK_MINIMO WHERE ID_PRODUCTO = 17;
-- Pestana B, conectada como TECHNO_APP: la lectura responde y la venta espera
--   SELECT ID_PRODUCTO, CODIGO, EXISTENCIA FROM TECHNO_OWN.V_PRODUCTO WHERE ID_PRODUCTO = 17;
--   DECLARE
--     v_id NUMBER;
--   BEGIN
--     DBMS_OUTPUT.PUT_LINE('Inicio: ' || TO_CHAR(SYSDATE, 'HH24:MI:SS'));
--     TECHNO_DEV.sp_crear_factura(2, 1, 0, v_id);
--     TECHNO_DEV.sp_agregar_linea(2, v_id, 17, 1);
--     TECHNO_DEV.sp_cerrar_factura(v_id, 'EFECTIVO', NULL);
--     DBMS_OUTPUT.PUT_LINE('Fin:    ' || TO_CHAR(SYSDATE, 'HH24:MI:SS') || ' - factura ' || v_id);
--   END;
--   /
-- Pestana A: escribir ROLLBACK; y ejecutarlo. La venta de la pestana B termina.
