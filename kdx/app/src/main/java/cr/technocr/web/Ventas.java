package cr.technocr.web;

import static cr.technocr.web.Formularios.decimal;
import static cr.technocr.web.Formularios.ejecutar;
import static cr.technocr.web.Formularios.texto;

import java.math.BigDecimal;
import java.time.LocalDate;
import java.util.List;
import java.util.Map;
import java.util.Objects;

import cr.technocr.datos.Consultas;
import cr.technocr.datos.Operaciones;
import cr.technocr.seguridad.UsuarioSesion;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.format.annotation.DateTimeFormat;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

/** Inicio, facturas, abonos, anulaciones, clientes y reportes. */
@Controller
public class Ventas {
    private final Consultas consultas;
    private final Operaciones operaciones;

    public Ventas(Consultas consultas, Operaciones operaciones) {
        this.consultas = consultas;
        this.operaciones = operaciones;
    }

    @GetMapping("/login")
    String login() {
        return "login";
    }

    @GetMapping("/denegado")
    String denegado(Model m) {
        m.addAttribute("mensaje", "Su rol no permite realizar esta operación.");
        return "fallo";
    }

    @PostMapping("/denegado")
    String denegadoEnvio(Model m) {
        return denegado(m);
    }

    @GetMapping("/")
    String inicio(Model m) {
        LocalDate hoy = consultas.hoy();
        var ventas = consultas.ventas(hoy.minusDays(29), hoy);
        var masVendidos = consultas.masVendidos(hoy.minusDays(29), hoy).stream().limit(5).toList();
        m.addAttribute("vendido", suma(ventas, "TOTAL"));
        m.addAttribute("emitidas", suma(ventas, "FACTURAS").intValue());
        m.addAttribute("porCobrar", suma(consultas.clientes(), "SALDO_PENDIENTE"));
        m.addAttribute("vencidas", consultas.cuentasVencidas(hoy).size());
        m.addAttribute("bajoStock", consultas.bajoStock());
        m.addAttribute("recientes", consultas.facturas().stream().limit(6).toList());
        m.addAttribute("masVendidos", masVendidos);
        m.addAttribute("tope", masVendidos.stream().map(p -> (Number) p.get("UNIDADES"))
                .mapToInt(Number::intValue).max().orElse(1));
        return "inicio";
    }

    private static BigDecimal suma(List<Map<String, Object>> filas, String columna) {
        return filas.stream().map(f -> (BigDecimal) f.get(columna)).filter(Objects::nonNull)
                .reduce(BigDecimal.ZERO, BigDecimal::add);
    }

    @GetMapping("/facturas")
    String facturas(Model m) {
        m.addAttribute("facturas", consultas.facturas());
        return "facturas";
    }

    @GetMapping("/facturas/nueva")
    String nueva(Model m) {
        m.addAttribute("clientes", consultas.clientes().stream().filter(c -> "A".equals(c.get("ESTADO"))).toList());
        m.addAttribute("productos", consultas.productosActivos());
        return "factura-nueva";
    }

    @PostMapping("/facturas/nueva")
    String emitir(@AuthenticationPrincipal UsuarioSesion u, @RequestParam long cliente, @RequestParam int dias,
            @RequestParam(required = false) String metodo, @RequestParam(required = false) String referencia,
            HttpServletRequest pedido, RedirectAttributes flash) {
        return ejecutar(flash, "/facturas/nueva", "Factura emitida.", () -> "/facturas/"
                + operaciones.emitirFactura(u.getId(), cliente, dias, dias == 0 ? metodo : null, texto(referencia),
                        Formularios.lineasVenta(pedido)));
    }

    @GetMapping("/facturas/{id}")
    String detalle(@PathVariable long id, Model m) {
        m.addAttribute("f", consultas.factura(id));
        m.addAttribute("lineas", consultas.lineas(id));
        return "factura";
    }

    @PostMapping("/facturas/{id}/abono")
    String abono(@AuthenticationPrincipal UsuarioSesion u, @PathVariable long id, @RequestParam String monto,
            @RequestParam String metodo, @RequestParam(required = false) String referencia, RedirectAttributes flash) {
        return ejecutar(flash, "/facturas/" + id, "Abono registrado.", () -> {
            operaciones.registrarPago(u.getId(), id, decimal(monto), metodo, texto(referencia));
            return "/facturas/" + id;
        });
    }

    @PostMapping("/facturas/{id}/anular")
    String anular(@AuthenticationPrincipal UsuarioSesion u, @PathVariable long id, @RequestParam String motivo,
            RedirectAttributes flash) {
        return ejecutar(flash, "/facturas/" + id, "Factura anulada y existencias devueltas.", () -> {
            operaciones.anularFactura(u.getId(), id, texto(motivo));
            return "/facturas/" + id;
        });
    }

    @GetMapping("/clientes")
    String clientes(@RequestParam(required = false) Long editar, Model m) {
        var clientes = consultas.clientes();
        m.addAttribute("clientes", clientes);
        m.addAttribute("edicion", Formularios.buscar(clientes, "ID_CLIENTE", editar));
        return "clientes";
    }

    @PostMapping("/clientes/editar")
    String editarCliente(@AuthenticationPrincipal UsuarioSesion u, @RequestParam long cliente,
            @RequestParam String nombre, @RequestParam(required = false) String correo,
            @RequestParam(required = false) String telefono, @RequestParam String limite,
            @RequestParam String estado, RedirectAttributes flash) {
        return ejecutar(flash, "/clientes?editar=" + cliente, "Cliente actualizado.", () -> {
            operaciones.actualizarCliente(u.getId(), cliente, texto(nombre), texto(correo), texto(telefono),
                    decimal(limite), estado);
            return "/clientes";
        });
    }

    @PostMapping("/clientes/nuevo")
    String nuevoCliente(@AuthenticationPrincipal UsuarioSesion u, @RequestParam String identificacion,
            @RequestParam String nombre, @RequestParam(required = false) String correo,
            @RequestParam(required = false) String telefono, @RequestParam(required = false) String limite,
            RedirectAttributes flash) {
        return ejecutar(flash, "/clientes", "Cliente registrado.", () -> {
            operaciones.crearCliente(u.getId(), texto(identificacion), texto(nombre), texto(correo), texto(telefono),
                    decimal(limite));
            return "/clientes";
        });
    }

    @GetMapping("/reportes")
    String reportes(@RequestParam(required = false) @DateTimeFormat(iso = DateTimeFormat.ISO.DATE) LocalDate desde,
            @RequestParam(required = false) @DateTimeFormat(iso = DateTimeFormat.ISO.DATE) LocalDate hasta,
            @RequestParam(required = false) @DateTimeFormat(iso = DateTimeFormat.ISO.DATE) LocalDate corte, Model m) {
        LocalDate h = hasta != null ? hasta : consultas.hoy();
        LocalDate d = desde != null ? desde : h.minusDays(30);
        LocalDate c = corte != null ? corte : consultas.hoy();
        m.addAttribute("desde", d);
        m.addAttribute("hasta", h);
        m.addAttribute("corte", c);
        m.addAttribute("ventas", consultas.ventas(d, h));
        m.addAttribute("masVendidos", consultas.masVendidos(d, h));
        m.addAttribute("vencidas", consultas.cuentasVencidas(c));
        return "reportes";
    }
}
