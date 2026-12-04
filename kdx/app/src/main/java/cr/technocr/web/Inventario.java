package cr.technocr.web;

import static cr.technocr.web.Formularios.decimal;
import static cr.technocr.web.Formularios.ejecutar;
import static cr.technocr.web.Formularios.texto;

import cr.technocr.datos.Consultas;
import cr.technocr.datos.Operaciones;
import cr.technocr.seguridad.UsuarioSesion;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

/** Productos, categorias, proveedores, compras, ajustes, kardex y auditoria. */
@Controller
public class Inventario {
    private final Consultas consultas;
    private final Operaciones operaciones;

    public Inventario(Consultas consultas, Operaciones operaciones) {
        this.consultas = consultas;
        this.operaciones = operaciones;
    }

    @GetMapping("/productos")
    String productos(@RequestParam(required = false) Long editar,
            @RequestParam(required = false) Long categoria, Model m) {
        var productos = consultas.productos();
        var categorias = consultas.categorias();
        m.addAttribute("productos", productos);
        m.addAttribute("categorias", categorias);
        m.addAttribute("edicion", Formularios.buscar(productos, "ID_PRODUCTO", editar));
        m.addAttribute("edicionCategoria", Formularios.buscar(categorias, "ID_CATEGORIA", categoria));
        return "productos";
    }

    @PostMapping("/productos/editar")
    String editarProducto(@AuthenticationPrincipal UsuarioSesion u, @RequestParam long producto,
            @RequestParam long categoria, @RequestParam String nombre, @RequestParam int minimo,
            @RequestParam String estado, RedirectAttributes flash) {
        return ejecutar(flash, "/productos?editar=" + producto, "Producto actualizado.", () -> {
            operaciones.actualizarProducto(u.getId(), producto, categoria, texto(nombre), minimo, estado);
            return "/productos";
        });
    }

    @PostMapping("/categorias/editar")
    String editarCategoria(@AuthenticationPrincipal UsuarioSesion u, @RequestParam long categoria,
            @RequestParam String nombre, @RequestParam String estado, RedirectAttributes flash) {
        return ejecutar(flash, "/productos?categoria=" + categoria, "Categoría actualizada.", () -> {
            operaciones.actualizarCategoria(u.getId(), categoria, texto(nombre), estado);
            return "/productos";
        });
    }

    @PostMapping("/productos/nuevo")
    String nuevoProducto(@AuthenticationPrincipal UsuarioSesion u, @RequestParam long categoria,
            @RequestParam String codigo, @RequestParam String nombre, @RequestParam String precio,
            @RequestParam(defaultValue = "0") int minimo, RedirectAttributes flash) {
        return ejecutar(flash, "/productos", "Producto registrado.", () -> {
            operaciones.crearProducto(u.getId(), categoria, texto(codigo), texto(nombre), decimal(precio), minimo);
            return "/productos";
        });
    }

    @PostMapping("/categorias/nueva")
    String nuevaCategoria(@AuthenticationPrincipal UsuarioSesion u, @RequestParam String nombre,
            RedirectAttributes flash) {
        return ejecutar(flash, "/productos", "Categoría registrada.", () -> {
            operaciones.crearCategoria(u.getId(), texto(nombre));
            return "/productos";
        });
    }

    @PostMapping("/productos/precio")
    String precio(@AuthenticationPrincipal UsuarioSesion u, @RequestParam long producto, @RequestParam String precio,
            RedirectAttributes flash) {
        return ejecutar(flash, "/productos", "Precio actualizado.", () -> {
            operaciones.cambiarPrecio(u.getId(), producto, decimal(precio));
            return "/productos";
        });
    }

    @PostMapping("/inventario/ajuste")
    String ajuste(@AuthenticationPrincipal UsuarioSesion u, @RequestParam long producto, @RequestParam int cantidad,
            @RequestParam String observacion, RedirectAttributes flash) {
        return ejecutar(flash, "/productos", "Ajuste registrado.", () -> {
            operaciones.registrarAjuste(u.getId(), producto, cantidad, texto(observacion));
            return "/productos";
        });
    }

    @GetMapping("/productos/{id}/kardex")
    String kardex(@PathVariable long id, Model m) {
        m.addAttribute("p", consultas.producto(id));
        m.addAttribute("movimientos", consultas.kardex(id));
        return "kardex";
    }

    @GetMapping("/proveedores")
    String proveedores(@RequestParam(required = false) Long editar, Model m) {
        var proveedores = consultas.proveedores();
        m.addAttribute("proveedores", proveedores);
        m.addAttribute("edicion", Formularios.buscar(proveedores, "ID_PROVEEDOR", editar));
        return "proveedores";
    }

    @PostMapping("/proveedores/editar")
    String editarProveedor(@AuthenticationPrincipal UsuarioSesion u, @RequestParam long proveedor,
            @RequestParam String nombre, @RequestParam(required = false) String correo,
            @RequestParam(required = false) String telefono, @RequestParam String estado, RedirectAttributes flash) {
        return ejecutar(flash, "/proveedores?editar=" + proveedor, "Proveedor actualizado.", () -> {
            operaciones.actualizarProveedor(u.getId(), proveedor, texto(nombre), texto(correo), texto(telefono), estado);
            return "/proveedores";
        });
    }

    @PostMapping("/proveedores/nuevo")
    String nuevoProveedor(@AuthenticationPrincipal UsuarioSesion u, @RequestParam String identificacion,
            @RequestParam String nombre, @RequestParam(required = false) String correo,
            @RequestParam(required = false) String telefono, RedirectAttributes flash) {
        return ejecutar(flash, "/proveedores", "Proveedor registrado.", () -> {
            operaciones.crearProveedor(u.getId(), texto(identificacion), texto(nombre), texto(correo), texto(telefono));
            return "/proveedores";
        });
    }

    @GetMapping("/compras/nueva")
    String compra(Model m) {
        m.addAttribute("proveedores",
                consultas.proveedores().stream().filter(p -> "A".equals(p.get("ESTADO"))).toList());
        m.addAttribute("productos", consultas.productosActivos());
        return "compra-nueva";
    }

    @PostMapping("/compras/nueva")
    String registrarCompra(@AuthenticationPrincipal UsuarioSesion u, @RequestParam long proveedor,
            @RequestParam(required = false) String documento, HttpServletRequest pedido, RedirectAttributes flash) {
        return ejecutar(flash, "/compras/nueva", "Compra registrada: existencias y costo promedio actualizados.", () -> {
            operaciones.registrarCompra(u.getId(), proveedor, texto(documento), Formularios.lineasCompra(pedido));
            return "/productos";
        });
    }

    @GetMapping("/auditoria")
    String auditoria(Model m) {
        m.addAttribute("registros", consultas.auditoria());
        return "auditoria";
    }
}
