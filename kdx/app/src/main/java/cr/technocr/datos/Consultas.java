package cr.technocr.datos;

import java.sql.CallableStatement;
import java.sql.Date;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.LocalDate;
import java.util.ArrayList;
import java.util.List;
import java.util.Map;

import oracle.jdbc.OracleTypes;
import org.springframework.jdbc.core.CallableStatementCallback;
import org.springframework.jdbc.core.ColumnMapRowMapper;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;

/** Lecturas: solo vistas y funciones que devuelven cursores. La aplicacion no conoce las tablas. */
@Repository
public class Consultas {
    private final JdbcTemplate jdbc;

    public Consultas(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    /** Fecha del servidor de base de datos: con ella se registran las ventas (en Oracle Cloud es UTC). */
    public LocalDate hoy() {
        return jdbc.queryForObject("SELECT TRUNC(SYSDATE) FROM DUAL", Date.class).toLocalDate();
    }

    public List<Map<String, Object>> productos() {
        return jdbc.queryForList("SELECT * FROM TECHNO_OWN.V_PRODUCTO ORDER BY NOMBRE");
    }

    public List<Map<String, Object>> productosActivos() {
        return jdbc.queryForList("SELECT * FROM TECHNO_OWN.V_PRODUCTO WHERE ESTADO = 'A' ORDER BY NOMBRE");
    }

    public Map<String, Object> producto(long id) {
        return jdbc.queryForMap("SELECT * FROM TECHNO_OWN.V_PRODUCTO WHERE ID_PRODUCTO = ?", id);
    }

    public List<Map<String, Object>> bajoStock() {
        return jdbc.queryForList("SELECT * FROM TECHNO_OWN.V_PRODUCTOS_BAJO_STOCK ORDER BY FALTANTE DESC, NOMBRE");
    }

    public List<Map<String, Object>> categorias() {
        return jdbc.queryForList("SELECT * FROM TECHNO_OWN.V_CATEGORIA ORDER BY NOMBRE");
    }

    public List<Map<String, Object>> clientes() {
        return jdbc.queryForList("SELECT c.*, s.SALDO_PENDIENTE, s.CREDITO_DISPONIBLE FROM TECHNO_OWN.V_CLIENTE c "
                + "JOIN TECHNO_OWN.V_SALDO_CLIENTE s ON s.ID_CLIENTE = c.ID_CLIENTE ORDER BY c.NOMBRE");
    }

    public List<Map<String, Object>> proveedores() {
        return jdbc.queryForList("SELECT * FROM TECHNO_OWN.V_PROVEEDOR ORDER BY NOMBRE");
    }

    public List<Map<String, Object>> facturas() {
        return jdbc.queryForList("SELECT * FROM TECHNO_OWN.V_FACTURA_TOTALES ORDER BY ID_FACTURA DESC "
                + "FETCH FIRST 200 ROWS ONLY");
    }

    public Map<String, Object> factura(long id) {
        return jdbc.queryForMap("SELECT * FROM TECHNO_OWN.V_FACTURA_TOTALES WHERE ID_FACTURA = ?", id);
    }

    public List<Map<String, Object>> lineas(long idFactura) {
        return jdbc.queryForList("SELECT * FROM TECHNO_OWN.V_FACTURA_DETALLE WHERE ID_FACTURA = ? "
                + "ORDER BY ID_DETALLE_FACTURA", idFactura);
    }

    public List<Map<String, Object>> auditoria() {
        return jdbc.queryForList("SELECT * FROM TECHNO_OWN.V_AUDITORIA ORDER BY ID_AUDITORIA DESC "
                + "FETCH FIRST 200 ROWS ONLY");
    }

    public List<Map<String, Object>> kardex(long idProducto) {
        return cursor("{? = call TECHNO_DEV.fn_kardex_producto(?)}", cs -> cs.setLong(2, idProducto));
    }

    public List<Map<String, Object>> ventas(LocalDate desde, LocalDate hasta) {
        return cursor("{? = call TECHNO_DEV.fn_ventas_periodo(?, ?)}", rango(desde, hasta));
    }

    public List<Map<String, Object>> masVendidos(LocalDate desde, LocalDate hasta) {
        return cursor("{? = call TECHNO_DEV.fn_mas_vendidos(?, ?)}", rango(desde, hasta));
    }

    public List<Map<String, Object>> cuentasVencidas(LocalDate corte) {
        return cursor("{? = call TECHNO_DEV.fn_cxc_vencidas(?)}", cs -> cs.setDate(2, Date.valueOf(corte)));
    }

    private interface Parametros {
        void poner(CallableStatement cs) throws SQLException;
    }

    private static Parametros rango(LocalDate desde, LocalDate hasta) {
        return cs -> {
            cs.setDate(2, Date.valueOf(desde));
            cs.setDate(3, Date.valueOf(hasta));
        };
    }

    /** Recorre un SYS_REFCURSOR devuelto por una funcion PL/SQL. */
    private List<Map<String, Object>> cursor(String llamada, Parametros parametros) {
        CallableStatementCallback<List<Map<String, Object>>> leer = cs -> {
            cs.registerOutParameter(1, OracleTypes.CURSOR);
            parametros.poner(cs);
            cs.execute();
            var filas = new ArrayList<Map<String, Object>>();
            var mapear = new ColumnMapRowMapper();
            try (ResultSet rs = (ResultSet) cs.getObject(1)) {
                while (rs.next()) {
                    filas.add(mapear.mapRow(rs, filas.size()));
                }
            }
            return filas;
        };
        return jdbc.execute(llamada, leer);
    }
}
