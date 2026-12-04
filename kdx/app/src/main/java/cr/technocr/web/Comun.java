package cr.technocr.web;

import cr.technocr.seguridad.UsuarioSesion;
import jakarta.servlet.http.HttpServletRequest;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.dao.DataAccessException;
import org.springframework.dao.EmptyResultDataAccessException;
import org.springframework.http.HttpStatus;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.transaction.TransactionException;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.ControllerAdvice;
import org.springframework.web.bind.annotation.ExceptionHandler;
import org.springframework.web.bind.annotation.ModelAttribute;
import org.springframework.web.bind.annotation.ResponseStatus;

/** Datos comunes a todas las paginas y manejo de las fallas no previstas. */
@ControllerAdvice
public class Comun {
    private static final Logger LOG = LoggerFactory.getLogger(Comun.class);

    @ModelAttribute("usuario")
    UsuarioSesion usuario(@AuthenticationPrincipal UsuarioSesion usuario) {
        return usuario;
    }

    @ModelAttribute("ruta")
    String ruta(HttpServletRequest pedido) {
        return pedido.getRequestURI();
    }

    @ExceptionHandler(EmptyResultDataAccessException.class)
    @ResponseStatus(HttpStatus.NOT_FOUND)
    String noEncontrado(Model modelo) {
        modelo.addAttribute("mensaje", "El registro solicitado no existe.");
        return "fallo";
    }

    @ExceptionHandler({DataAccessException.class, TransactionException.class})
    @ResponseStatus(HttpStatus.INTERNAL_SERVER_ERROR)
    String baseDeDatos(Exception e, Model modelo) {
        LOG.error("Falla de base de datos", e);
        modelo.addAttribute("mensaje", ErroresOracle.mensaje(e));
        return "fallo";
    }
}
