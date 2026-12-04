package cr.technocr.web;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.function.Supplier;

import cr.technocr.datos.Operaciones.Linea;
import cr.technocr.datos.Operaciones.LineaCompra;
import jakarta.servlet.http.HttpServletRequest;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.dao.DataAccessException;
import org.springframework.transaction.TransactionException;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

/** Lectura de formularios y ejecucion de operaciones con mensaje de exito o de error. */
final class Formularios {
    private static final Logger LOG = LoggerFactory.getLogger(Formularios.class);

    private Formularios() {
    }

    /** Ejecuta la operacion; devuelve la redireccion de exito o la de error con el mensaje. */
    static String ejecutar(RedirectAttributes flash, String siFalla, String mensaje, Supplier<String> operacion) {
        try {
            String destino = operacion.get();
            flash.addFlashAttribute("exito", mensaje);
            return "redirect:" + destino;
        } catch (IllegalArgumentException e) {
            flash.addFlashAttribute("error", e instanceof NumberFormatException
                    ? "Hay un valor numérico inválido." : e.getMessage());
        } catch (DataAccessException | TransactionException e) {
            LOG.warn("Operación rechazada: {}", e.getMessage());
            flash.addFlashAttribute("error", ErroresOracle.mensaje(e));
        }
        return "redirect:" + siFalla;
    }

    /** Fila que se va a editar, o null si no se pidio ninguna. */
    static Map<String, Object> buscar(List<Map<String, Object>> filas, String columna, Long id) {
        return id == null ? null
                : filas.stream().filter(f -> ((Number) f.get(columna)).longValue() == id).findFirst().orElse(null);
    }

    static BigDecimal decimal(String texto) {
        return texto == null || texto.isBlank() ? BigDecimal.ZERO : new BigDecimal(texto.trim());
    }

    static String texto(String valor) {
        return valor == null || valor.isBlank() ? null : valor.trim();
    }

    /** Lineas de venta; un producto repetido se suma en una sola linea. */
    static List<Linea> lineasVenta(HttpServletRequest pedido) {
        Map<Long, Linea> lineas = new LinkedHashMap<>();
        for (String[] f : filas(pedido, "descuento")) {
            var nueva = new Linea(Long.parseLong(f[0]), Integer.parseInt(f[1].trim()), decimal(f[2]));
            lineas.merge(nueva.idProducto(), nueva, (a, b) -> {
                if (a.descuento().compareTo(b.descuento()) != 0) {
                    throw new IllegalArgumentException("Un producto repetido debe tener el mismo descuento.");
                }
                return new Linea(a.idProducto(), a.cantidad() + b.cantidad(), a.descuento());
            });
        }
        return exigirLineas(new ArrayList<>(lineas.values()));
    }

    static List<LineaCompra> lineasCompra(HttpServletRequest pedido) {
        var lineas = new ArrayList<LineaCompra>();
        for (String[] f : filas(pedido, "costo")) {
            if (f[2].isBlank()) {
                throw new IllegalArgumentException("Cada línea de compra requiere el costo unitario.");
            }
            lineas.add(new LineaCompra(Long.parseLong(f[0]), Integer.parseInt(f[1].trim()), decimal(f[2])));
        }
        return exigirLineas(lineas);
    }

    private static List<String[]> filas(HttpServletRequest pedido, String tercero) {
        String[] productos = pedido.getParameterValues("producto");
        String[] cantidades = pedido.getParameterValues("cantidad");
        String[] otros = pedido.getParameterValues(tercero);
        var filas = new ArrayList<String[]>();
        if (productos == null || cantidades == null || otros == null) {
            return filas;
        }
        for (int i = 0; i < productos.length && i < cantidades.length && i < otros.length; i++) {
            if (!productos[i].isBlank()) {
                filas.add(new String[] {productos[i], cantidades[i], otros[i]});
            }
        }
        return filas;
    }

    private static <T> List<T> exigirLineas(List<T> lineas) {
        if (lineas.isEmpty()) {
            throw new IllegalArgumentException("Agregue al menos una línea con producto y cantidad.");
        }
        return lineas;
    }
}
