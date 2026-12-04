package cr.technocr;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertThrows;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.CountDownLatch;
import java.util.concurrent.Executors;
import java.util.concurrent.Future;
import java.util.concurrent.atomic.AtomicInteger;

import cr.technocr.datos.Consultas;
import cr.technocr.datos.Operaciones;
import cr.technocr.datos.Operaciones.Linea;
import cr.technocr.datos.Operaciones.LineaCompra;
import cr.technocr.web.ErroresOracle;
import org.junit.jupiter.api.DisplayName;
import org.junit.jupiter.api.Test;
import org.junit.jupiter.api.function.Executable;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.jdbc.core.JdbcTemplate;

/**
 * Pruebas de integridad, consistencia, atomicidad y aislamiento ejecutadas desde la aplicacion, con la
 * cuenta TECHNO_APP. Requieren una base con los scripts instalados y las variables DB_URL y DB_PASSWORD.
 * Crean sus propios productos y clientes, pero dejan datos: ejecutarlas solo en desarrollo.
 */
@SpringBootTest
class PruebasTransaccionalesTest {
    private static final long ADMIN = 1, VENDEDOR = 2, BODEGUERO = 3, PROVEEDOR = 1, CONSUMIDOR = 1;
    private static final AtomicInteger SERIE = new AtomicInteger();

    @Autowired
    Operaciones operaciones;
    @Autowired
    Consultas consultas;
    @Autowired
    JdbcTemplate jdbc;

    // ---------------------------------------------------------------- integridad
    @Test
    @DisplayName("Integridad: la cuenta de la aplicacion no lee las tablas")
    void sinAccesoALasTablas() {
        falla(942, () -> jdbc.queryForList("SELECT * FROM TECHNO_OWN.PRODUCTO_TB"));
    }

    @Test
    @DisplayName("Integridad: las reglas de negocio se validan en la base de datos")
    void reglasDeNegocio() {
        long producto = producto(5);
        falla(20002, () -> vender(BODEGUERO, CONSUMIDOR, 0, producto, 1));
        falla(20008, () -> operaciones.emitirFactura(VENDEDOR, CONSUMIDOR, 0, "EFECTIVO", null,
                List.of(new Linea(producto, 1, BigDecimal.valueOf(15)))));
        falla(20012, () -> operaciones.cambiarPrecio(ADMIN, producto, BigDecimal.ONE));
        falla(20015, () -> operaciones.crearCliente(ADMIN, "1-1111-1111", "Repetido", null, null, BigDecimal.ZERO));
        falla(20006, () -> vender(VENDEDOR, CONSUMIDOR, 30, producto, 1));
        assertEquals(5, existencia(producto));
    }

    @Test
    @DisplayName("Integridad: una factura emitida no admite mas lineas ni un segundo cierre")
    void facturaCerrada() {
        long producto = producto(5);
        long factura = vender(VENDEDOR, CONSUMIDOR, 0, producto, 1);
        falla(20009, () -> jdbc.update("{call TECHNO_DEV.sp_cerrar_factura(?, 'EFECTIVO', NULL)}", factura));
        falla(20009, () -> jdbc.update("{call TECHNO_DEV.sp_agregar_linea(2, ?, ?, 1, 0)}", factura, producto(1)));
        assertEquals(monto(factura, "TOTAL"), monto(factura, "PAGADO"));
        assertEquals(4, existencia(producto));
    }

    @Test
    @DisplayName("Integridad: una compra confirmada no admite mas lineas ni un segundo cierre")
    void compraCerrada() {
        long producto = producto(0);
        long compra = operaciones.registrarCompra(BODEGUERO, PROVEEDOR, "PRUEBA",
                List.of(new LineaCompra(producto, 3, BigDecimal.valueOf(500))));
        falla(20010, () -> jdbc.update("{call TECHNO_DEV.sp_agregar_linea_compra(?, ?, 1, 500)}", compra,
                producto(0)));
        falla(20010, () -> jdbc.update("{call TECHNO_DEV.sp_cerrar_compra(?)}", compra));
        assertEquals(3, existencia(producto));
    }

    @Test
    @DisplayName("Integridad: editar e inactivar catalogos respeta roles y reglas")
    void edicionDeCatalogos() {
        long producto = producto(5);
        falla(20002, () -> operaciones.actualizarProducto(VENDEDOR, producto, 1, "Editado", 2, "A"));
        operaciones.actualizarProducto(BODEGUERO, producto, 1, "Editado", 2, "I");
        assertEquals("Editado", consultas.producto(producto).get("NOMBRE"));
        falla(20004, () -> vender(VENDEDOR, CONSUMIDOR, 0, producto, 1));

        long cliente = cliente(5_000);
        vender(VENDEDOR, cliente, 30, producto(1), 1);
        falla(20002, () -> operaciones.actualizarCliente(VENDEDOR, cliente, "Editado", null, null,
                BigDecimal.valueOf(9_000), "A"));
        falla(20006, () -> operaciones.actualizarCliente(ADMIN, cliente, "Editado", null, null,
                BigDecimal.valueOf(100), "A"));
        operaciones.actualizarCliente(VENDEDOR, cliente, "Editado", null, null, BigDecimal.valueOf(5_000), "I");
        falla(20003, () -> vender(VENDEDOR, cliente, 30, producto(1), 1));
        falla(20010, () -> operaciones.actualizarCliente(ADMIN, CONSUMIDOR, "Otro", null, null, BigDecimal.TEN, "A"));
        falla(20002, () -> operaciones.crearCliente(VENDEDOR, "T-" + unico(), "Con credito", null, null,
                BigDecimal.TEN));

        String unico = unico();
        operaciones.crearProveedor(ADMIN, "P-" + unico, "Proveedor de prueba", null, null);
        long proveedor = jdbc.queryForObject(
                "SELECT ID_PROVEEDOR FROM TECHNO_OWN.V_PROVEEDOR WHERE IDENTIFICACION = ?", Long.class, "P-" + unico);
        operaciones.actualizarProveedor(BODEGUERO, proveedor, "Editado", null, null, "I");
        falla(20011, () -> operaciones.registrarCompra(BODEGUERO, proveedor, "PRUEBA",
                List.of(new LineaCompra(producto(0), 1, BigDecimal.ONE))));

        operaciones.crearCategoria(ADMIN, "Cat " + unico);
        long categoria = jdbc.queryForObject("SELECT ID_CATEGORIA FROM TECHNO_OWN.V_CATEGORIA WHERE NOMBRE = ?",
                Long.class, "Cat " + unico);
        operaciones.actualizarCategoria(BODEGUERO, categoria, "Cat " + unico, "I");
        falla(20010, () -> operaciones.crearProducto(ADMIN, categoria, "T-" + unico(), "Sin categoria",
                BigDecimal.TEN, 0));
    }

    // ---------------------------------------------------------------- consistencia
    @Test
    @DisplayName("Consistencia: totales, pago, existencia y kardex coinciden")
    void consistencia() {
        long producto = producto(10);
        long factura = vender(VENDEDOR, CONSUMIDOR, 0, producto, 3);
        assertEquals(0, new BigDecimal("3390").compareTo(monto(factura, "TOTAL")));
        assertEquals(0, monto(factura, "SALDO").signum());
        assertEquals(7, existencia(producto));
        operaciones.anularFactura(ADMIN, factura, "Prueba de anulacion");
        assertEquals(10, existencia(producto));
        assertEquals(0, jdbc.queryForObject("SELECT COUNT(*) FROM TECHNO_OWN.V_PRODUCTO p WHERE p.EXISTENCIA <> "
                + "NVL((SELECT SUM(k.CANTIDAD) FROM TECHNO_OWN.V_KARDEX k WHERE k.ID_PRODUCTO = p.ID_PRODUCTO), 0)",
                Integer.class));
    }

    // ---------------------------------------------------------------- atomicidad
    @Test
    @DisplayName("Atomicidad: una linea sin existencia deshace la factura completa")
    void atomicidad() {
        long conExistencia = producto(5);
        long agotado = producto(0);
        int facturas = facturas();
        falla(20005, () -> operaciones.emitirFactura(VENDEDOR, CONSUMIDOR, 0, "EFECTIVO", null,
                List.of(new Linea(conExistencia, 2, BigDecimal.ZERO), new Linea(agotado, 1, BigDecimal.ZERO))));
        assertEquals(facturas, facturas());
        assertEquals(5, existencia(conExistencia));
        assertEquals(1, consultas.kardex(conExistencia).size());
    }

    // ---------------------------------------------------------------- aislamiento
    @Test
    @DisplayName("Aislamiento: 10 ventas simultaneas de 5 unidades no causan sobreventa")
    void sinSobreventa() throws Exception {
        long producto = producto(5);
        var r = simultaneas(10, i -> vender(VENDEDOR, CONSUMIDOR, 0, producto, 1));
        System.out.println("Sobreventa: " + r);
        assertEquals(5, r.exitos());
        assertEquals(0, existencia(producto));
    }

    @Test
    @DisplayName("Aislamiento: abonos simultaneos no superan el saldo")
    void sinSobrepago() throws Exception {
        long factura = vender(VENDEDOR, cliente(1_000_000), 30, producto(1), 1);
        BigDecimal saldo = monto(factura, "SALDO");
        var r = simultaneas(8, i -> operaciones.registrarPago(VENDEDOR, factura, saldo, "SINPE", "P" + i));
        System.out.println("Sobrepago: " + r);
        assertEquals(1, r.exitos());
        assertEquals(0, monto(factura, "SALDO").signum());
    }

    @Test
    @DisplayName("Aislamiento: ventas a credito simultaneas no exceden el limite")
    void sinExcesoDeCredito() throws Exception {
        long cliente = cliente(2_300); // cada venta de una unidad cuesta 1130: caben 2
        var productos = new ArrayList<Long>();
        for (int i = 0; i < 8; i++) {
            productos.add(producto(1)); // productos distintos: solo compiten por el credito
        }
        var r = simultaneas(8, i -> vender(VENDEDOR, cliente, 30, productos.get(i), 1));
        System.out.println("Credito: " + r);
        assertEquals(2, r.exitos());
    }

    @Test
    @DisplayName("Aislamiento: compras y ventas simultaneas no pierden existencias")
    void sinActualizacionPerdida() throws Exception {
        long producto = producto(50);
        var r = simultaneas(30, i -> {
            if (i % 2 == 0) {
                vender(VENDEDOR, CONSUMIDOR, 0, producto, 1);
            } else {
                comprar(producto, 2);
            }
        });
        System.out.println("Compra y venta: " + r);
        assertEquals(30, r.exitos());
        assertEquals(50 - 15 + 30, existencia(producto));
    }

    // ---------------------------------------------------------------- apoyo
    record Resultado(int exitos, List<String> rechazos) {
        @Override
        public String toString() {
            var codigos = rechazos.stream().distinct().toList();
            return exitos + " confirmadas, " + rechazos.size() + " rechazadas " + codigos;
        }
    }

    interface Tarea {
        void ejecutar(int i);
    }

    /** Lanza n hilos que arrancan a la vez, cada uno con su propia conexion y transaccion. */
    private static Resultado simultaneas(int n, Tarea tarea) throws Exception {
        var salida = new CountDownLatch(1);
        try (var hilos = Executors.newFixedThreadPool(n)) {
            var pendientes = new ArrayList<Future<?>>();
            for (int i = 0; i < n; i++) {
                int numero = i;
                pendientes.add(hilos.submit(() -> {
                    salida.await();
                    tarea.ejecutar(numero);
                    return null;
                }));
            }
            salida.countDown();
            int exitos = 0;
            var rechazos = new ArrayList<String>();
            for (var p : pendientes) {
                try {
                    p.get();
                    exitos++;
                } catch (java.util.concurrent.ExecutionException e) {
                    rechazos.add("ORA-" + ErroresOracle.codigo(e.getCause()));
                }
            }
            return new Resultado(exitos, rechazos);
        }
    }

    private static void falla(int codigo, Executable accion) {
        var error = assertThrows(RuntimeException.class, accion);
        assertEquals(codigo, ErroresOracle.codigo(error), error.getMessage());
    }

    private static String unico() {
        return Long.toString(System.currentTimeMillis(), 36) + SERIE.incrementAndGet();
    }

    /** Producto nuevo de precio 1000 (1130 con IVA) y la existencia indicada. */
    private long producto(int existencia) {
        String codigo = "T-" + unico();
        operaciones.crearProducto(ADMIN, 1, codigo, "Producto de prueba " + codigo, BigDecimal.valueOf(1000), 0);
        long id = jdbc.queryForObject("SELECT ID_PRODUCTO FROM TECHNO_OWN.V_PRODUCTO WHERE CODIGO = ?", Long.class,
                codigo);
        if (existencia > 0) {
            comprar(id, existencia);
        }
        return id;
    }

    private long cliente(long limite) {
        String identificacion = "T-" + unico();
        operaciones.crearCliente(ADMIN, identificacion, "Cliente de prueba", null, null, BigDecimal.valueOf(limite));
        return jdbc.queryForObject("SELECT ID_CLIENTE FROM TECHNO_OWN.V_CLIENTE WHERE IDENTIFICACION = ?", Long.class,
                identificacion);
    }

    private void comprar(long producto, int cantidad) {
        operaciones.registrarCompra(BODEGUERO, PROVEEDOR, "PRUEBA",
                List.of(new LineaCompra(producto, cantidad, BigDecimal.valueOf(500))));
    }

    private long vender(long usuario, long cliente, int dias, long producto, int cantidad) {
        return operaciones.emitirFactura(usuario, cliente, dias, dias == 0 ? "EFECTIVO" : null, null,
                List.of(new Linea(producto, cantidad, BigDecimal.ZERO)));
    }

    private int existencia(long producto) {
        return ((Number) consultas.producto(producto).get("EXISTENCIA")).intValue();
    }

    private BigDecimal monto(long factura, String columna) {
        return (BigDecimal) consultas.factura(factura).get(columna);
    }

    private int facturas() {
        return jdbc.queryForObject("SELECT COUNT(*) FROM TECHNO_OWN.V_FACTURA_TOTALES", Integer.class);
    }
}
