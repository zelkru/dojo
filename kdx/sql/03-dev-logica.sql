-- TECHNO_DEV

-- Funciones
CREATE OR REPLACE FUNCTION FN_EXISTENCIA_DISPONIBLE (p_id_producto IN NUMBER)
RETURN NUMBER IS
  v_existencia NUMBER;
BEGIN
  SELECT EXISTENCIA INTO v_existencia FROM TECHNO_OWN.PRODUCTO_TB WHERE ID_PRODUCTO = p_id_producto;
  RETURN v_existencia;
EXCEPTION
  WHEN NO_DATA_FOUND THEN
    RAISE_APPLICATION_ERROR(-20004, 'El producto ' || p_id_producto || ' no existe.');
END FN_EXISTENCIA_DISPONIBLE;
/

CREATE OR REPLACE FUNCTION FN_ROL_USUARIO (p_id_usuario IN NUMBER)
RETURN VARCHAR2 IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_estado TECHNO_OWN.USUARIO_APP_TB.ESTADO%TYPE;
BEGIN
  SELECT ROL, ESTADO INTO v_rol, v_estado FROM TECHNO_OWN.USUARIO_APP_TB WHERE ID_USUARIO = p_id_usuario;
  IF v_estado <> 'A' THEN
    RAISE_APPLICATION_ERROR(-20001, 'El usuario ' || p_id_usuario || ' esta inactivo.');
  END IF;
  RETURN v_rol;
EXCEPTION
  WHEN NO_DATA_FOUND THEN
    RAISE_APPLICATION_ERROR(-20001, 'El usuario ' || p_id_usuario || ' no existe.');
END FN_ROL_USUARIO;
/

CREATE OR REPLACE FUNCTION FN_TOTAL_FACTURA (p_id_factura IN NUMBER)
RETURN NUMBER IS
  v_total NUMBER;
BEGIN
  SELECT TOTAL INTO v_total FROM TECHNO_OWN.V_FACTURA_TOTALES WHERE ID_FACTURA = p_id_factura;
  RETURN v_total;
END FN_TOTAL_FACTURA;
/

CREATE OR REPLACE FUNCTION FN_SALDO_FACTURA (p_id_factura IN NUMBER)
RETURN NUMBER IS
  v_saldo NUMBER;
BEGIN
  SELECT SALDO INTO v_saldo FROM TECHNO_OWN.V_FACTURA_TOTALES WHERE ID_FACTURA = p_id_factura;
  RETURN v_saldo;
EXCEPTION
  WHEN NO_DATA_FOUND THEN
    RAISE_APPLICATION_ERROR(-20009, 'La factura ' || p_id_factura || ' no existe.');
END FN_SALDO_FACTURA;
/

CREATE OR REPLACE FUNCTION FN_SALDO_CLIENTE (p_id_cliente IN NUMBER)
RETURN NUMBER IS
  v_saldo NUMBER;
BEGIN
  SELECT SALDO_PENDIENTE INTO v_saldo FROM TECHNO_OWN.V_SALDO_CLIENTE WHERE ID_CLIENTE = p_id_cliente;
  RETURN v_saldo;
END FN_SALDO_CLIENTE;
/


-- Procedimientos de facturacion
CREATE OR REPLACE PROCEDURE sp_crear_factura (
  p_id_usuario   IN  NUMBER,
  p_id_cliente   IN  NUMBER,
  p_dias_credito IN  NUMBER,
  p_id_factura   OUT NUMBER)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
  v_numero NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'VENDEDOR') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede emitir facturas.');
  END IF;

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.CLIENTE_TB WHERE ID_CLIENTE = p_id_cliente AND ESTADO = 'A';
  IF v_cuenta = 0 THEN
    RAISE_APPLICATION_ERROR(-20003, 'El cliente no existe o esta inactivo.');
  END IF;

  IF p_dias_credito IS NULL OR p_dias_credito < 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'El plazo de credito debe ser 0 o mayor.');
  END IF;

  SELECT TECHNO_OWN.SEQ_FACTURA.NEXTVAL, TECHNO_OWN.SEQ_NUMERO_FACTURA.NEXTVAL INTO p_id_factura, v_numero FROM DUAL;
  INSERT INTO TECHNO_OWN.FACTURA_TB (ID_FACTURA, ID_CLIENTE, ID_USUARIO, NUMERO_FACTURA, DIAS_CREDITO, ESTADO)
  VALUES (p_id_factura, p_id_cliente, p_id_usuario, v_numero, p_dias_credito, 'BORRADOR');  -- la emite sp_cerrar_factura
END sp_crear_factura;
/

CREATE OR REPLACE PROCEDURE sp_agregar_linea (
  p_id_usuario  IN NUMBER,
  p_id_factura  IN NUMBER,
  p_id_producto IN NUMBER,
  p_cantidad    IN NUMBER,
  p_descuento   IN NUMBER DEFAULT 0)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
  v_precio TECHNO_OWN.PRODUCTO_TB.PRECIO_VENTA%TYPE;
  v_estado TECHNO_OWN.PRODUCTO_TB.ESTADO%TYPE;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.FACTURA_TB WHERE ID_FACTURA = p_id_factura AND ESTADO = 'BORRADOR';
  IF v_cuenta = 0 THEN  -- una factura ya emitida no admite lineas
    RAISE_APPLICATION_ERROR(-20009, 'La factura no existe o ya no admite lineas.');
  END IF;

  IF p_cantidad IS NULL OR p_cantidad <= 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'La cantidad debe ser mayor que cero.');
  END IF;
  IF p_descuento < 0 OR p_descuento > 100 THEN
    RAISE_APPLICATION_ERROR(-20010, 'El descuento debe estar entre 0 y 100.');
  END IF;
  IF p_descuento > 10 AND v_rol <> 'ADMIN' THEN
    RAISE_APPLICATION_ERROR(-20008, 'Un descuento mayor a 10 % requiere un usuario administrador.');
  END IF;

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.DETALLE_FACTURA_TB
   WHERE ID_FACTURA = p_id_factura AND ID_PRODUCTO = p_id_producto;
  IF v_cuenta > 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'El producto ya esta en la factura.');
  END IF;

  BEGIN
    SELECT PRECIO_VENTA, ESTADO INTO v_precio, v_estado FROM TECHNO_OWN.PRODUCTO_TB WHERE ID_PRODUCTO = p_id_producto;
  EXCEPTION
    WHEN NO_DATA_FOUND THEN
      RAISE_APPLICATION_ERROR(-20004, 'El producto ' || p_id_producto || ' no existe.');
  END;
  IF v_estado <> 'A' THEN
    RAISE_APPLICATION_ERROR(-20004, 'El producto ' || p_id_producto || ' esta inactivo.');
  END IF;

  -- el UPDATE condicionado bloquea la fila: dos ventas del mismo producto no pueden dejar la existencia negativa
  UPDATE TECHNO_OWN.PRODUCTO_TB SET EXISTENCIA = EXISTENCIA - p_cantidad
   WHERE ID_PRODUCTO = p_id_producto AND EXISTENCIA >= p_cantidad;
  IF SQL%ROWCOUNT = 0 THEN
    RAISE_APPLICATION_ERROR(-20005, 'Existencia insuficiente del producto ' || p_id_producto
      || ': disponible ' || FN_EXISTENCIA_DISPONIBLE(p_id_producto) || ', solicitado ' || p_cantidad || '.');
  END IF;

  INSERT INTO TECHNO_OWN.DETALLE_FACTURA_TB (ID_DETALLE_FACTURA, ID_FACTURA, ID_PRODUCTO, CANTIDAD, PRECIO_UNITARIO, PORC_DESCUENTO, PORC_IMPUESTO)
  VALUES (TECHNO_OWN.SEQ_DETALLE_FACTURA.NEXTVAL, p_id_factura, p_id_producto, p_cantidad, v_precio, p_descuento, 13);

  INSERT INTO TECHNO_OWN.MOVIMIENTO_INVENTARIO_TB (ID_MOVIMIENTO, ID_PRODUCTO, ID_USUARIO, ID_FACTURA, TIPO, CANTIDAD)
  VALUES (TECHNO_OWN.SEQ_MOVIMIENTO.NEXTVAL, p_id_producto, p_id_usuario, p_id_factura, 'VENTA', -p_cantidad);
END sp_agregar_linea;
/

CREATE OR REPLACE PROCEDURE sp_cerrar_factura (
  p_id_factura  IN NUMBER,
  p_metodo_pago IN VARCHAR2,
  p_referencia  IN VARCHAR2)
IS
  v_dias    TECHNO_OWN.FACTURA_TB.DIAS_CREDITO%TYPE;
  v_cliente TECHNO_OWN.FACTURA_TB.ID_CLIENTE%TYPE;
  v_usuario TECHNO_OWN.FACTURA_TB.ID_USUARIO%TYPE;
  v_limite  TECHNO_OWN.CLIENTE_TB.LIMITE_CREDITO%TYPE;
  v_total   NUMBER;
  v_cuenta  NUMBER;
BEGIN
  BEGIN
    SELECT DIAS_CREDITO, ID_CLIENTE, ID_USUARIO INTO v_dias, v_cliente, v_usuario
      FROM TECHNO_OWN.FACTURA_TB WHERE ID_FACTURA = p_id_factura AND ESTADO = 'BORRADOR'
       FOR UPDATE;
  EXCEPTION
    WHEN NO_DATA_FOUND THEN
      RAISE_APPLICATION_ERROR(-20009, 'La factura no existe o ya fue cerrada.');
  END;

  v_total := FN_TOTAL_FACTURA(p_id_factura);
  IF v_total = 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'La factura no tiene lineas.');
  END IF;

  IF v_dias = 0 THEN  -- contado: se registra el pago por el total
    SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.METODO_PAGO_TB WHERE METODO_PAGO = p_metodo_pago;
    IF v_cuenta = 0 THEN
      RAISE_APPLICATION_ERROR(-20010, 'Una venta de contado requiere un metodo de pago valido.');
    END IF;
    INSERT INTO TECHNO_OWN.PAGO_TB (ID_PAGO, ID_FACTURA, ID_USUARIO, METODO_PAGO, MONTO, REFERENCIA)
    VALUES (TECHNO_OWN.SEQ_PAGO.NEXTVAL, p_id_factura, v_usuario, p_metodo_pago, v_total, p_referencia);
  END IF;

  IF v_dias > 0 THEN
    -- bloquea al cliente: dos ventas a credito simultaneas se validan una despues de la otra
    SELECT LIMITE_CREDITO INTO v_limite FROM TECHNO_OWN.CLIENTE_TB WHERE ID_CLIENTE = v_cliente FOR UPDATE;
  END IF;

  UPDATE TECHNO_OWN.FACTURA_TB SET ESTADO = 'EMITIDA' WHERE ID_FACTURA = p_id_factura;

  IF v_dias > 0 THEN  -- credito: el saldo del cliente, con esta factura, no puede pasar su limite
    IF FN_SALDO_CLIENTE(v_cliente) > v_limite THEN
      RAISE_APPLICATION_ERROR(-20006, 'Limite de credito excedido: limite ' || v_limite
        || ', saldo con esta factura ' || FN_SALDO_CLIENTE(v_cliente) || '.');
    END IF;
  END IF;

  COMMIT;
END sp_cerrar_factura;
/

CREATE OR REPLACE PROCEDURE sp_registrar_pago (
  p_id_usuario  IN NUMBER,
  p_id_factura  IN NUMBER,
  p_monto       IN NUMBER,
  p_metodo_pago IN VARCHAR2,
  p_referencia  IN VARCHAR2)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
  v_saldo  NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'VENDEDOR') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede registrar pagos.');
  END IF;

  BEGIN  -- bloquea la factura: dos abonos simultaneos no pueden superar el saldo
    SELECT ID_FACTURA INTO v_cuenta FROM TECHNO_OWN.FACTURA_TB
     WHERE ID_FACTURA = p_id_factura AND ESTADO = 'EMITIDA' FOR UPDATE;
  EXCEPTION
    WHEN NO_DATA_FOUND THEN
      RAISE_APPLICATION_ERROR(-20009, 'La factura no existe o esta anulada.');
  END;
  IF p_monto IS NULL OR p_monto <= 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'El monto debe ser mayor que cero.');
  END IF;

  v_saldo := FN_SALDO_FACTURA(p_id_factura);
  IF p_monto > v_saldo THEN
    RAISE_APPLICATION_ERROR(-20007, 'El abono (' || p_monto || ') supera el saldo de la factura (' || v_saldo || ').');
  END IF;

  INSERT INTO TECHNO_OWN.PAGO_TB (ID_PAGO, ID_FACTURA, ID_USUARIO, METODO_PAGO, MONTO, REFERENCIA)
  VALUES (TECHNO_OWN.SEQ_PAGO.NEXTVAL, p_id_factura, p_id_usuario, p_metodo_pago, p_monto, p_referencia);
  COMMIT;
END sp_registrar_pago;
/

CREATE OR REPLACE PROCEDURE sp_anular_factura (
  p_id_usuario IN NUMBER,
  p_id_factura IN NUMBER,
  p_motivo     IN VARCHAR2)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol <> 'ADMIN' THEN
    RAISE_APPLICATION_ERROR(-20002, 'Solo un administrador puede anular facturas.');
  END IF;

  BEGIN
    SELECT ID_FACTURA INTO v_cuenta FROM TECHNO_OWN.FACTURA_TB
     WHERE ID_FACTURA = p_id_factura AND ESTADO = 'EMITIDA' FOR UPDATE;
  EXCEPTION
    WHEN NO_DATA_FOUND THEN
      RAISE_APPLICATION_ERROR(-20009, 'La factura no existe o ya esta anulada.');
  END;
  IF p_motivo IS NULL THEN
    RAISE_APPLICATION_ERROR(-20010, 'La anulacion requiere un motivo.');
  END IF;

  -- se devuelve la existencia de cada linea y se registra en el kardex
  FOR linea IN (SELECT ID_PRODUCTO, CANTIDAD FROM TECHNO_OWN.DETALLE_FACTURA_TB WHERE ID_FACTURA = p_id_factura) LOOP
    UPDATE TECHNO_OWN.PRODUCTO_TB SET EXISTENCIA = EXISTENCIA + linea.CANTIDAD WHERE ID_PRODUCTO = linea.ID_PRODUCTO;
    INSERT INTO TECHNO_OWN.MOVIMIENTO_INVENTARIO_TB (ID_MOVIMIENTO, ID_PRODUCTO, ID_USUARIO, ID_FACTURA, TIPO, CANTIDAD)
    VALUES (TECHNO_OWN.SEQ_MOVIMIENTO.NEXTVAL, linea.ID_PRODUCTO, p_id_usuario, p_id_factura, 'ANULACION', linea.CANTIDAD);
  END LOOP;

  UPDATE TECHNO_OWN.FACTURA_TB SET ESTADO = 'ANULADA', MOTIVO_ANULACION = p_motivo WHERE ID_FACTURA = p_id_factura;
  COMMIT;
EXCEPTION
  WHEN OTHERS THEN
    ROLLBACK;
    RAISE;
END sp_anular_factura;
/

-- Procedimientos de inventario
CREATE OR REPLACE PROCEDURE sp_crear_compra (
  p_id_usuario   IN  NUMBER,
  p_id_proveedor IN  NUMBER,
  p_num_doc      IN  VARCHAR2,
  p_id_compra    OUT NUMBER)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'BODEGUERO') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede registrar compras.');
  END IF;

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.PROVEEDOR_TB WHERE ID_PROVEEDOR = p_id_proveedor AND ESTADO = 'A';
  IF v_cuenta = 0 THEN
    RAISE_APPLICATION_ERROR(-20011, 'El proveedor no existe o esta inactivo.');
  END IF;

  SELECT TECHNO_OWN.SEQ_COMPRA.NEXTVAL INTO p_id_compra FROM DUAL;
  INSERT INTO TECHNO_OWN.COMPRA_TB (ID_COMPRA, ID_PROVEEDOR, ID_USUARIO, NUM_DOC_PROVEEDOR)
  VALUES (p_id_compra, p_id_proveedor, p_id_usuario, p_num_doc);
END sp_crear_compra;
/

CREATE OR REPLACE PROCEDURE sp_agregar_linea_compra (
  p_id_compra   IN NUMBER,
  p_id_producto IN NUMBER,
  p_cantidad    IN NUMBER,
  p_costo       IN NUMBER)
IS
  v_usuario    TECHNO_OWN.COMPRA_TB.ID_USUARIO%TYPE;
  v_existencia TECHNO_OWN.PRODUCTO_TB.EXISTENCIA%TYPE;
  v_costo_prom TECHNO_OWN.PRODUCTO_TB.COSTO_PROMEDIO%TYPE;
  v_estado     TECHNO_OWN.PRODUCTO_TB.ESTADO%TYPE;
  v_confirmada TECHNO_OWN.COMPRA_TB.CONFIRMADA%TYPE;
  v_cuenta     NUMBER;
BEGIN
  BEGIN
    SELECT ID_USUARIO, CONFIRMADA INTO v_usuario, v_confirmada
      FROM TECHNO_OWN.COMPRA_TB WHERE ID_COMPRA = p_id_compra
       FOR UPDATE;
  EXCEPTION
    WHEN NO_DATA_FOUND THEN
      RAISE_APPLICATION_ERROR(-20010, 'La compra no existe.');
  END;
  IF v_confirmada = 'S' THEN
    RAISE_APPLICATION_ERROR(-20010, 'La compra ya fue confirmada y no admite mas lineas.');
  END IF;
  IF p_cantidad IS NULL OR p_cantidad <= 0 OR p_costo IS NULL OR p_costo < 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'La cantidad debe ser mayor que cero y el costo no puede ser negativo.');
  END IF;

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.DETALLE_COMPRA_TB WHERE ID_COMPRA = p_id_compra AND ID_PRODUCTO = p_id_producto;
  IF v_cuenta > 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'El producto ya esta en la compra.');
  END IF;

  BEGIN
    SELECT EXISTENCIA, COSTO_PROMEDIO, ESTADO INTO v_existencia, v_costo_prom, v_estado
      FROM TECHNO_OWN.PRODUCTO_TB WHERE ID_PRODUCTO = p_id_producto
       FOR UPDATE;  -- una venta simultanea no puede cambiar la existencia mientras se recalcula
  EXCEPTION
    WHEN NO_DATA_FOUND THEN
      RAISE_APPLICATION_ERROR(-20004, 'El producto ' || p_id_producto || ' no existe.');
  END;
  IF v_estado <> 'A' THEN
    RAISE_APPLICATION_ERROR(-20004, 'El producto ' || p_id_producto || ' esta inactivo.');
  END IF;

  INSERT INTO TECHNO_OWN.DETALLE_COMPRA_TB (ID_DETALLE_COMPRA, ID_COMPRA, ID_PRODUCTO, CANTIDAD, COSTO_UNITARIO)
  VALUES (TECHNO_OWN.SEQ_DETALLE_COMPRA.NEXTVAL, p_id_compra, p_id_producto, p_cantidad, p_costo);

  -- costo promedio ponderado
  UPDATE TECHNO_OWN.PRODUCTO_TB
     SET EXISTENCIA     = v_existencia + p_cantidad,
         COSTO_PROMEDIO = ROUND((v_existencia * v_costo_prom + p_cantidad * p_costo) / (v_existencia + p_cantidad), 2)
   WHERE ID_PRODUCTO = p_id_producto;

  INSERT INTO TECHNO_OWN.MOVIMIENTO_INVENTARIO_TB (ID_MOVIMIENTO, ID_PRODUCTO, ID_USUARIO, ID_COMPRA, TIPO, CANTIDAD)
  VALUES (TECHNO_OWN.SEQ_MOVIMIENTO.NEXTVAL, p_id_producto, v_usuario, p_id_compra, 'COMPRA', p_cantidad);
END sp_agregar_linea_compra;
/

CREATE OR REPLACE PROCEDURE sp_cerrar_compra (p_id_compra IN NUMBER) IS
  v_confirmada TECHNO_OWN.COMPRA_TB.CONFIRMADA%TYPE;
  v_cuenta     NUMBER;
BEGIN
  BEGIN
    SELECT CONFIRMADA INTO v_confirmada FROM TECHNO_OWN.COMPRA_TB WHERE ID_COMPRA = p_id_compra
       FOR UPDATE;
  EXCEPTION
    WHEN NO_DATA_FOUND THEN
      RAISE_APPLICATION_ERROR(-20010, 'La compra no existe.');
  END;
  IF v_confirmada = 'S' THEN
    RAISE_APPLICATION_ERROR(-20010, 'La compra ya fue confirmada.');
  END IF;
  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.DETALLE_COMPRA_TB WHERE ID_COMPRA = p_id_compra;
  IF v_cuenta = 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'La compra no tiene lineas.');
  END IF;
  UPDATE TECHNO_OWN.COMPRA_TB SET CONFIRMADA = 'S' WHERE ID_COMPRA = p_id_compra;
  COMMIT;
END sp_cerrar_compra;
/

CREATE OR REPLACE PROCEDURE sp_registrar_ajuste (
  p_id_usuario  IN NUMBER,
  p_id_producto IN NUMBER,
  p_cantidad    IN NUMBER,
  p_observacion IN VARCHAR2)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'BODEGUERO') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede registrar ajustes.');
  END IF;
  IF p_cantidad IS NULL OR p_cantidad = 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'La cantidad del ajuste no puede ser cero.');
  END IF;
  IF p_observacion IS NULL THEN
    RAISE_APPLICATION_ERROR(-20010, 'El ajuste requiere una observacion.');
  END IF;

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.PRODUCTO_TB WHERE ID_PRODUCTO = p_id_producto;
  IF v_cuenta = 0 THEN
    RAISE_APPLICATION_ERROR(-20004, 'El producto ' || p_id_producto || ' no existe.');
  END IF;

  UPDATE TECHNO_OWN.PRODUCTO_TB SET EXISTENCIA = EXISTENCIA + p_cantidad
   WHERE ID_PRODUCTO = p_id_producto AND EXISTENCIA + p_cantidad >= 0;
  IF SQL%ROWCOUNT = 0 THEN
    RAISE_APPLICATION_ERROR(-20005, 'El ajuste dejaria la existencia en negativo.');
  END IF;

  INSERT INTO TECHNO_OWN.MOVIMIENTO_INVENTARIO_TB (ID_MOVIMIENTO, ID_PRODUCTO, ID_USUARIO, TIPO, CANTIDAD, OBSERVACION)
  VALUES (TECHNO_OWN.SEQ_MOVIMIENTO.NEXTVAL, p_id_producto, p_id_usuario, 'AJUSTE', p_cantidad, p_observacion);
  COMMIT;
END sp_registrar_ajuste;
/

-- Procedimientos de catalogo
CREATE OR REPLACE PROCEDURE sp_crear_cliente (
  p_id_usuario     IN  NUMBER,
  p_identificacion IN  VARCHAR2,
  p_nombre         IN  VARCHAR2,
  p_correo         IN  VARCHAR2,
  p_telefono       IN  VARCHAR2,
  p_limite_credito IN  NUMBER,
  p_id_cliente     OUT NUMBER)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'VENDEDOR') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede registrar clientes.');
  END IF;
  IF v_rol <> 'ADMIN' AND NVL(p_limite_credito, 0) > 0 THEN
    RAISE_APPLICATION_ERROR(-20002, 'Solo un administrador puede autorizar credito a un cliente.');
  END IF;
  IF p_identificacion IS NULL OR p_nombre IS NULL OR NVL(p_limite_credito, 0) < 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'Identificacion y nombre son obligatorios y el limite no puede ser negativo.');
  END IF;

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.CLIENTE_TB WHERE IDENTIFICACION = p_identificacion;
  IF v_cuenta > 0 THEN
    RAISE_APPLICATION_ERROR(-20015, 'Ya existe un cliente con la identificacion ' || p_identificacion || '.');
  END IF;

  SELECT TECHNO_OWN.SEQ_CLIENTE.NEXTVAL INTO p_id_cliente FROM DUAL;
  INSERT INTO TECHNO_OWN.CLIENTE_TB (ID_CLIENTE, IDENTIFICACION, NOMBRE, CORREO, TELEFONO, LIMITE_CREDITO)
  VALUES (p_id_cliente, p_identificacion, p_nombre, p_correo, p_telefono, NVL(p_limite_credito, 0));
  COMMIT;
END sp_crear_cliente;
/

CREATE OR REPLACE PROCEDURE sp_crear_producto (
  p_id_usuario   IN  NUMBER,
  p_id_categoria IN  NUMBER,
  p_codigo       IN  VARCHAR2,
  p_nombre       IN  VARCHAR2,
  p_precio_venta IN  NUMBER,
  p_stock_minimo IN  NUMBER,
  p_id_producto  OUT NUMBER)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'BODEGUERO') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede registrar productos.');
  END IF;
  IF p_codigo IS NULL OR p_nombre IS NULL OR p_precio_venta IS NULL OR p_precio_venta < 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'Codigo, nombre y precio (0 o mayor) son obligatorios.');
  END IF;

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.PRODUCTO_TB WHERE CODIGO = p_codigo;
  IF v_cuenta > 0 THEN
    RAISE_APPLICATION_ERROR(-20015, 'Ya existe un producto con el codigo ' || p_codigo || '.');
  END IF;
  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.CATEGORIA_TB WHERE ID_CATEGORIA = p_id_categoria AND ESTADO = 'A';
  IF v_cuenta = 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'La categoria ' || p_id_categoria || ' no existe o esta inactiva.');
  END IF;

  SELECT TECHNO_OWN.SEQ_PRODUCTO.NEXTVAL INTO p_id_producto FROM DUAL;
  INSERT INTO TECHNO_OWN.PRODUCTO_TB (ID_PRODUCTO, ID_CATEGORIA, CODIGO, NOMBRE, PRECIO_VENTA, STOCK_MINIMO)
  VALUES (p_id_producto, p_id_categoria, p_codigo, p_nombre, p_precio_venta, NVL(p_stock_minimo, 0));
  COMMIT;
END sp_crear_producto;
/

CREATE OR REPLACE PROCEDURE sp_cambiar_precio (
  p_id_usuario  IN NUMBER,
  p_id_producto IN NUMBER,
  p_precio      IN NUMBER)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol <> 'ADMIN' THEN
    RAISE_APPLICATION_ERROR(-20002, 'Solo un administrador puede cambiar precios.');
  END IF;
  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.PRODUCTO_TB WHERE ID_PRODUCTO = p_id_producto;
  IF v_cuenta = 0 THEN
    RAISE_APPLICATION_ERROR(-20004, 'El producto ' || p_id_producto || ' no existe.');
  END IF;
  -- el trigger TRG_PRODUCTO_PRECIO_BIU valida el precio contra el costo y TRG_PRODUCTO_PRECIO_AUD lo audita
  UPDATE TECHNO_OWN.PRODUCTO_TB SET PRECIO_VENTA = p_precio WHERE ID_PRODUCTO = p_id_producto;
  COMMIT;
END sp_cambiar_precio;
/

CREATE OR REPLACE PROCEDURE sp_crear_categoria (
  p_id_usuario   IN  NUMBER,
  p_nombre       IN  VARCHAR2,
  p_id_categoria OUT NUMBER)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'BODEGUERO') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede registrar categorias.');
  END IF;
  IF p_nombre IS NULL THEN
    RAISE_APPLICATION_ERROR(-20010, 'El nombre es obligatorio.');
  END IF;

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.CATEGORIA_TB WHERE UPPER(NOMBRE) = UPPER(p_nombre);
  IF v_cuenta > 0 THEN
    RAISE_APPLICATION_ERROR(-20015, 'Ya existe la categoria ' || p_nombre || '.');
  END IF;

  SELECT TECHNO_OWN.SEQ_CATEGORIA.NEXTVAL INTO p_id_categoria FROM DUAL;
  INSERT INTO TECHNO_OWN.CATEGORIA_TB (ID_CATEGORIA, NOMBRE) VALUES (p_id_categoria, p_nombre);
  COMMIT;
END sp_crear_categoria;
/

CREATE OR REPLACE PROCEDURE sp_crear_proveedor (
  p_id_usuario     IN  NUMBER,
  p_identificacion IN  VARCHAR2,
  p_nombre         IN  VARCHAR2,
  p_correo         IN  VARCHAR2,
  p_telefono       IN  VARCHAR2,
  p_id_proveedor   OUT NUMBER)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'BODEGUERO') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede registrar proveedores.');
  END IF;
  IF p_identificacion IS NULL OR p_nombre IS NULL THEN
    RAISE_APPLICATION_ERROR(-20010, 'Identificacion y nombre son obligatorios.');
  END IF;

  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.PROVEEDOR_TB WHERE IDENTIFICACION = p_identificacion;
  IF v_cuenta > 0 THEN
    RAISE_APPLICATION_ERROR(-20015, 'Ya existe un proveedor con la identificacion ' || p_identificacion || '.');
  END IF;

  SELECT TECHNO_OWN.SEQ_PROVEEDOR.NEXTVAL INTO p_id_proveedor FROM DUAL;
  INSERT INTO TECHNO_OWN.PROVEEDOR_TB (ID_PROVEEDOR, IDENTIFICACION, NOMBRE, CORREO, TELEFONO)
  VALUES (p_id_proveedor, p_identificacion, p_nombre, p_correo, p_telefono);
  COMMIT;
END sp_crear_proveedor;
/

-- Edicion e inactivacion de catalogos. Nada se borra: ESTADO pasa a 'I'.
CREATE OR REPLACE PROCEDURE sp_actualizar_categoria (
  p_id_usuario   IN NUMBER,
  p_id_categoria IN NUMBER,
  p_nombre       IN VARCHAR2,
  p_estado       IN VARCHAR2)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_cuenta NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'BODEGUERO') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede modificar categorias.');
  END IF;
  IF p_nombre IS NULL OR p_estado IS NULL OR p_estado NOT IN ('A', 'I') THEN
    RAISE_APPLICATION_ERROR(-20010, 'El nombre es obligatorio y el estado debe ser activo o inactivo.');
  END IF;
  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.CATEGORIA_TB
   WHERE UPPER(NOMBRE) = UPPER(p_nombre) AND ID_CATEGORIA <> p_id_categoria;
  IF v_cuenta > 0 THEN
    RAISE_APPLICATION_ERROR(-20015, 'Ya existe la categoria ' || p_nombre || '.');
  END IF;
  UPDATE TECHNO_OWN.CATEGORIA_TB SET NOMBRE = p_nombre, ESTADO = p_estado WHERE ID_CATEGORIA = p_id_categoria;
  IF SQL%ROWCOUNT = 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'La categoria ' || p_id_categoria || ' no existe.');
  END IF;
  COMMIT;
END sp_actualizar_categoria;
/

CREATE OR REPLACE PROCEDURE sp_actualizar_producto (
  p_id_usuario   IN NUMBER,
  p_id_producto  IN NUMBER,
  p_id_categoria IN NUMBER,
  p_nombre       IN VARCHAR2,
  p_stock_minimo IN NUMBER,
  p_estado       IN VARCHAR2)
IS
  v_rol       TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_categoria TECHNO_OWN.PRODUCTO_TB.ID_CATEGORIA%TYPE;
  v_cuenta    NUMBER;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'BODEGUERO') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede modificar productos.');
  END IF;
  IF p_nombre IS NULL OR p_stock_minimo IS NULL OR p_stock_minimo < 0
     OR p_estado IS NULL OR p_estado NOT IN ('A', 'I') THEN
    RAISE_APPLICATION_ERROR(-20010, 'Nombre, stock minimo (0 o mayor) y estado son obligatorios.');
  END IF;
  BEGIN
    SELECT ID_CATEGORIA INTO v_categoria FROM TECHNO_OWN.PRODUCTO_TB WHERE ID_PRODUCTO = p_id_producto
       FOR UPDATE;
  EXCEPTION
    WHEN NO_DATA_FOUND THEN
      RAISE_APPLICATION_ERROR(-20004, 'El producto ' || p_id_producto || ' no existe.');
  END;
  -- se puede conservar una categoria inactiva, pero no mover el producto a una
  SELECT COUNT(*) INTO v_cuenta FROM TECHNO_OWN.CATEGORIA_TB
   WHERE ID_CATEGORIA = p_id_categoria AND (ESTADO = 'A' OR ID_CATEGORIA = v_categoria);
  IF v_cuenta = 0 THEN
    RAISE_APPLICATION_ERROR(-20010, 'La categoria ' || p_id_categoria || ' no existe o esta inactiva.');
  END IF;
  UPDATE TECHNO_OWN.PRODUCTO_TB
     SET ID_CATEGORIA = p_id_categoria, NOMBRE = p_nombre, STOCK_MINIMO = p_stock_minimo, ESTADO = p_estado
   WHERE ID_PRODUCTO = p_id_producto;
  COMMIT;
END sp_actualizar_producto;
/

CREATE OR REPLACE PROCEDURE sp_actualizar_cliente (
  p_id_usuario     IN NUMBER,
  p_id_cliente     IN NUMBER,
  p_nombre         IN VARCHAR2,
  p_correo         IN VARCHAR2,
  p_telefono       IN VARCHAR2,
  p_limite_credito IN NUMBER,
  p_estado         IN VARCHAR2)
IS
  v_rol    TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
  v_limite TECHNO_OWN.CLIENTE_TB.LIMITE_CREDITO%TYPE;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'VENDEDOR') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede modificar clientes.');
  END IF;
  IF p_nombre IS NULL OR p_limite_credito IS NULL OR p_limite_credito < 0
     OR p_estado IS NULL OR p_estado NOT IN ('A', 'I') THEN
    RAISE_APPLICATION_ERROR(-20010, 'Nombre, limite (0 o mayor) y estado son obligatorios.');
  END IF;
  IF p_id_cliente = 1 THEN
    RAISE_APPLICATION_ERROR(-20010, 'El cliente Consumidor final no se modifica.');
  END IF;
  BEGIN
    SELECT LIMITE_CREDITO INTO v_limite FROM TECHNO_OWN.CLIENTE_TB WHERE ID_CLIENTE = p_id_cliente
       FOR UPDATE;
  EXCEPTION
    WHEN NO_DATA_FOUND THEN
      RAISE_APPLICATION_ERROR(-20003, 'El cliente ' || p_id_cliente || ' no existe.');
  END;
  IF p_limite_credito <> v_limite THEN
    IF v_rol <> 'ADMIN' THEN
      RAISE_APPLICATION_ERROR(-20002, 'Solo un administrador puede cambiar el limite de credito.');
    END IF;
    IF p_limite_credito < FN_SALDO_CLIENTE(p_id_cliente) THEN
      RAISE_APPLICATION_ERROR(-20006, 'El limite no puede ser menor al saldo pendiente del cliente.');
    END IF;
  END IF;
  UPDATE TECHNO_OWN.CLIENTE_TB
     SET NOMBRE = p_nombre, CORREO = p_correo, TELEFONO = p_telefono,
         LIMITE_CREDITO = p_limite_credito, ESTADO = p_estado
   WHERE ID_CLIENTE = p_id_cliente;
  COMMIT;
END sp_actualizar_cliente;
/

CREATE OR REPLACE PROCEDURE sp_actualizar_proveedor (
  p_id_usuario   IN NUMBER,
  p_id_proveedor IN NUMBER,
  p_nombre       IN VARCHAR2,
  p_correo       IN VARCHAR2,
  p_telefono     IN VARCHAR2,
  p_estado       IN VARCHAR2)
IS
  v_rol TECHNO_OWN.USUARIO_APP_TB.ROL%TYPE;
BEGIN
  v_rol := FN_ROL_USUARIO(p_id_usuario);
  IF v_rol NOT IN ('ADMIN', 'BODEGUERO') THEN
    RAISE_APPLICATION_ERROR(-20002, 'El rol ' || v_rol || ' no puede modificar proveedores.');
  END IF;
  IF p_nombre IS NULL OR p_estado IS NULL OR p_estado NOT IN ('A', 'I') THEN
    RAISE_APPLICATION_ERROR(-20010, 'El nombre es obligatorio y el estado debe ser activo o inactivo.');
  END IF;
  UPDATE TECHNO_OWN.PROVEEDOR_TB
     SET NOMBRE = p_nombre, CORREO = p_correo, TELEFONO = p_telefono, ESTADO = p_estado
   WHERE ID_PROVEEDOR = p_id_proveedor;
  IF SQL%ROWCOUNT = 0 THEN
    RAISE_APPLICATION_ERROR(-20011, 'El proveedor ' || p_id_proveedor || ' no existe.');
  END IF;
  COMMIT;
END sp_actualizar_proveedor;
/

-- Reportes con cursores
CREATE OR REPLACE FUNCTION fn_ventas_periodo (p_desde IN DATE, p_hasta IN DATE) RETURN SYS_REFCURSOR IS
  c SYS_REFCURSOR;
BEGIN
  OPEN c FOR
    SELECT TRUNC(FECHA_EMISION) AS FECHA, COUNT(*) AS FACTURAS,
           SUM(SUBTOTAL) AS SUBTOTAL, SUM(DESCUENTO) AS DESCUENTO,
           SUM(IMPUESTO) AS IMPUESTO, SUM(TOTAL) AS TOTAL
      FROM TECHNO_OWN.V_FACTURA_TOTALES
     WHERE ESTADO = 'EMITIDA'
       AND FECHA_EMISION >= p_desde AND FECHA_EMISION < p_hasta + 1
     GROUP BY TRUNC(FECHA_EMISION)
     ORDER BY 1;
  RETURN c;
END fn_ventas_periodo;
/

CREATE OR REPLACE FUNCTION fn_mas_vendidos (p_desde IN DATE, p_hasta IN DATE) RETURN SYS_REFCURSOR IS
  c SYS_REFCURSOR;
BEGIN
  OPEN c FOR
    SELECT p.CODIGO, p.NOMBRE, SUM(d.CANTIDAD) AS UNIDADES, SUM(d.TOTAL_LINEA) AS MONTO
      FROM TECHNO_OWN.V_FACTURA_DETALLE d
      JOIN TECHNO_OWN.FACTURA_TB f ON f.ID_FACTURA = d.ID_FACTURA
      JOIN TECHNO_OWN.PRODUCTO_TB p ON p.ID_PRODUCTO = d.ID_PRODUCTO
     WHERE f.ESTADO = 'EMITIDA'
       AND f.FECHA_EMISION >= p_desde AND f.FECHA_EMISION < p_hasta + 1
     GROUP BY p.CODIGO, p.NOMBRE
     ORDER BY UNIDADES DESC, MONTO DESC;
  RETURN c;
END fn_mas_vendidos;
/

CREATE OR REPLACE FUNCTION fn_cxc_vencidas (p_al IN DATE DEFAULT TRUNC(SYSDATE)) RETURN SYS_REFCURSOR IS
  c SYS_REFCURSOR;
BEGIN
  OPEN c FOR
    SELECT NUMERO_FACTURA, CLIENTE, FECHA_VENCIMIENTO, TOTAL, PAGADO, SALDO,
           TRUNC(p_al) - TRUNC(FECHA_VENCIMIENTO) AS DIAS_VENCIDA
      FROM TECHNO_OWN.V_FACTURA_TOTALES
     WHERE ESTADO = 'EMITIDA' AND DIAS_CREDITO > 0 AND SALDO > 0
       AND TRUNC(FECHA_VENCIMIENTO) < TRUNC(p_al)
     ORDER BY FECHA_VENCIMIENTO;
  RETURN c;
END fn_cxc_vencidas;
/

CREATE OR REPLACE FUNCTION fn_kardex_producto (p_id_producto IN NUMBER) RETURN SYS_REFCURSOR IS
  c SYS_REFCURSOR;
BEGIN
  OPEN c FOR
    SELECT FECHA, TIPO, CANTIDAD, SALDO_CORRIDO, ID_COMPRA, ID_FACTURA, OBSERVACION
      FROM TECHNO_OWN.V_KARDEX WHERE ID_PRODUCTO = p_id_producto ORDER BY ID_MOVIMIENTO;
  RETURN c;
END fn_kardex_producto;
/

CREATE OR REPLACE PROCEDURE sp_imprimir_cxc_vencidas (p_al IN DATE DEFAULT TRUNC(SYSDATE)) IS
  CURSOR c_cxc (pc_al DATE) IS
    SELECT NUMERO_FACTURA, CLIENTE, SALDO, TRUNC(pc_al) - TRUNC(FECHA_VENCIMIENTO) AS DIAS
      FROM TECHNO_OWN.V_FACTURA_TOTALES
     WHERE ESTADO = 'EMITIDA' AND DIAS_CREDITO > 0 AND SALDO > 0
       AND TRUNC(FECHA_VENCIMIENTO) < TRUNC(pc_al)
     ORDER BY FECHA_VENCIMIENTO;
  v_fila  c_cxc%ROWTYPE;
  v_suma  NUMBER := 0;
BEGIN
  OPEN c_cxc(p_al);
  LOOP
    FETCH c_cxc INTO v_fila;
    EXIT WHEN c_cxc%NOTFOUND;
    DBMS_OUTPUT.PUT_LINE('Factura ' || v_fila.NUMERO_FACTURA || ' | ' || v_fila.CLIENTE
                         || ' | saldo ' || v_fila.SALDO || ' | ' || v_fila.DIAS || ' dias vencida');
    v_suma := v_suma + v_fila.SALDO;
  END LOOP;
  DBMS_OUTPUT.PUT_LINE(c_cxc%ROWCOUNT || ' facturas vencidas, saldo total ' || v_suma);
  CLOSE c_cxc;
END sp_imprimir_cxc_vencidas;
/

-- Privilegios para ROL_APP
BEGIN
  FOR o IN (SELECT object_name FROM user_objects WHERE object_type IN ('PROCEDURE', 'FUNCTION')) LOOP
    EXECUTE IMMEDIATE 'GRANT EXECUTE ON ' || o.object_name || ' TO ROL_APP';
  END LOOP;
END;
/
