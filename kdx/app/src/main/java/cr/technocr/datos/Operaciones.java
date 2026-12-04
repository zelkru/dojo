package cr.technocr.datos;

import java.math.BigDecimal;
import java.sql.Types;
import java.util.Comparator;
import java.util.List;
import java.util.Map;

import oracle.jdbc.OracleTypes;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.core.SqlOutParameter;
import org.springframework.jdbc.core.SqlParameter;
import org.springframework.jdbc.core.simple.SimpleJdbcCall;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

/**
 * Escrituras: cada metodo invoca procedimientos almacenados de TECHNO_DEV. Las reglas de negocio
 * viven en la base de datos; aqui solo se delimita la transaccion (si algo falla, ROLLBACK).
 */
@Service
@Transactional(rollbackFor = Exception.class)
public class Operaciones {

    public record Linea(long idProducto, int cantidad, BigDecimal descuento) {
    }

    public record LineaCompra(long idProducto, int cantidad, BigDecimal costo) {
    }

    private final JdbcTemplate jdbc;

    public Operaciones(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    /** Proceso principal: encabezado, lineas y cierre en una sola transaccion. */
    public long emitirFactura(long usuario, long cliente, int dias, String metodo, String referencia, List<Linea> lineas) {
        long factura = salida(llamada("SP_CREAR_FACTURA", "p_id_factura",
                "p_id_usuario", "p_id_cliente", "p_dias_credito")
                .execute(usuario, cliente, dias), "p_id_factura");
        var agregar = llamada("SP_AGREGAR_LINEA", null,
                "p_id_usuario", "p_id_factura", "p_id_producto", "p_cantidad", "p_descuento");
        // Mismo orden de productos en todas las ventas: dos facturas no se bloquean entre si (ORA-00060)
        lineas.stream().sorted(Comparator.comparingLong(Linea::idProducto))
                .forEach(l -> agregar.execute(usuario, factura, l.idProducto(), l.cantidad(), l.descuento()));
        llamada("SP_CERRAR_FACTURA", null, "p_id_factura", "p_metodo_pago", "p_referencia")
                .execute(factura, metodo, referencia);
        return factura;
    }

    public long registrarCompra(long usuario, long proveedor, String documento, List<LineaCompra> lineas) {
        long compra = salida(llamada("SP_CREAR_COMPRA", "p_id_compra",
                "p_id_usuario", "p_id_proveedor", "p_num_doc")
                .execute(usuario, proveedor, documento), "p_id_compra");
        var agregar = llamada("SP_AGREGAR_LINEA_COMPRA", null, "p_id_compra", "p_id_producto", "p_cantidad", "p_costo");
        lineas.stream().sorted(Comparator.comparingLong(LineaCompra::idProducto))
                .forEach(l -> agregar.execute(compra, l.idProducto(), l.cantidad(), l.costo()));
        llamada("SP_CERRAR_COMPRA", null, "p_id_compra").execute(compra);
        return compra;
    }

    public void registrarPago(long usuario, long factura, BigDecimal monto, String metodo, String referencia) {
        llamada("SP_REGISTRAR_PAGO", null, "p_id_usuario", "p_id_factura", "p_monto", "p_metodo_pago", "p_referencia")
                .execute(usuario, factura, monto, metodo, referencia);
    }

    public void anularFactura(long usuario, long factura, String motivo) {
        llamada("SP_ANULAR_FACTURA", null, "p_id_usuario", "p_id_factura", "p_motivo")
                .execute(usuario, factura, motivo);
    }

    public void registrarAjuste(long usuario, long producto, int cantidad, String observacion) {
        llamada("SP_REGISTRAR_AJUSTE", null, "p_id_usuario", "p_id_producto", "p_cantidad", "p_observacion")
                .execute(usuario, producto, cantidad, observacion);
    }

    public void crearCliente(long usuario, String identificacion, String nombre, String correo, String telefono,
            BigDecimal limite) {
        llamada("SP_CREAR_CLIENTE", "p_id_cliente",
                "p_id_usuario", "p_identificacion", "p_nombre", "p_correo", "p_telefono", "p_limite_credito")
                .execute(usuario, identificacion, nombre, correo, telefono, limite);
    }

    public void crearProveedor(long usuario, String identificacion, String nombre, String correo, String telefono) {
        llamada("SP_CREAR_PROVEEDOR", "p_id_proveedor",
                "p_id_usuario", "p_identificacion", "p_nombre", "p_correo", "p_telefono")
                .execute(usuario, identificacion, nombre, correo, telefono);
    }

    public void crearCategoria(long usuario, String nombre) {
        llamada("SP_CREAR_CATEGORIA", "p_id_categoria", "p_id_usuario", "p_nombre").execute(usuario, nombre);
    }

    public void crearProducto(long usuario, long categoria, String codigo, String nombre, BigDecimal precio,
            int stockMinimo) {
        llamada("SP_CREAR_PRODUCTO", "p_id_producto",
                "p_id_usuario", "p_id_categoria", "p_codigo", "p_nombre", "p_precio_venta", "p_stock_minimo")
                .execute(usuario, categoria, codigo, nombre, precio, stockMinimo);
    }

    public void cambiarPrecio(long usuario, long producto, BigDecimal precio) {
        llamada("SP_CAMBIAR_PRECIO", null, "p_id_usuario", "p_id_producto", "p_precio")
                .execute(usuario, producto, precio);
    }

    public void actualizarCategoria(long usuario, long categoria, String nombre, String estado) {
        llamada("SP_ACTUALIZAR_CATEGORIA", null, "p_id_usuario", "p_id_categoria", "p_nombre", "p_estado")
                .execute(usuario, categoria, nombre, estado);
    }

    public void actualizarProducto(long usuario, long producto, long categoria, String nombre, int stockMinimo,
            String estado) {
        llamada("SP_ACTUALIZAR_PRODUCTO", null,
                "p_id_usuario", "p_id_producto", "p_id_categoria", "p_nombre", "p_stock_minimo", "p_estado")
                .execute(usuario, producto, categoria, nombre, stockMinimo, estado);
    }

    public void actualizarCliente(long usuario, long cliente, String nombre, String correo, String telefono,
            BigDecimal limite, String estado) {
        llamada("SP_ACTUALIZAR_CLIENTE", null, "p_id_usuario", "p_id_cliente", "p_nombre", "p_correo", "p_telefono",
                "p_limite_credito", "p_estado")
                .execute(usuario, cliente, nombre, correo, telefono, limite, estado);
    }

    public void actualizarProveedor(long usuario, long proveedor, String nombre, String correo, String telefono,
            String estado) {
        llamada("SP_ACTUALIZAR_PROVEEDOR", null,
                "p_id_usuario", "p_id_proveedor", "p_nombre", "p_correo", "p_telefono", "p_estado")
                .execute(usuario, proveedor, nombre, correo, telefono, estado);
    }

    /** Declara los parametros a mano: TECHNO_APP solo tiene EXECUTE. El de salida va siempre al final. */
    private SimpleJdbcCall llamada(String procedimiento, String salida, String... entradas) {
        var llamada = new SimpleJdbcCall(jdbc)
                .withSchemaName("TECHNO_DEV")
                .withProcedureName(procedimiento)
                .withoutProcedureColumnMetaDataAccess();
        for (String nombre : entradas) {
            llamada.addDeclaredParameter(new SqlParameter(nombre, tipo(nombre)));
        }
        if (salida != null) {
            llamada.addDeclaredParameter(new SqlOutParameter(salida, OracleTypes.NUMBER));
        }
        return llamada;
    }

    private static int tipo(String parametro) {
        return switch (parametro) {
            case "p_num_doc", "p_metodo_pago", "p_referencia", "p_motivo", "p_observacion", "p_identificacion",
                    "p_nombre", "p_correo", "p_telefono", "p_codigo", "p_estado" -> Types.VARCHAR;
            default -> Types.NUMERIC;
        };
    }

    private static long salida(Map<String, Object> resultado, String nombre) {
        return ((Number) resultado.get(nombre)).longValue();
    }
}
