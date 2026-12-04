package cr.technocr.seguridad;

import java.util.List;

import org.springframework.security.core.authority.SimpleGrantedAuthority;
import org.springframework.security.core.userdetails.User;

/** Usuario autenticado: conserva el ID que los procedimientos reciben para validar el rol. */
public class UsuarioSesion extends User {
    private final long id;
    private final String nombre;
    private final String rol;

    public UsuarioSesion(long id, String username, String hash, String nombre, String rol, boolean activo) {
        super(username, hash, activo, true, true, true, List.of(new SimpleGrantedAuthority("ROLE_" + rol)));
        this.id = id;
        this.nombre = nombre;
        this.rol = rol;
    }

    public long getId() {
        return id;
    }

    public String getNombre() {
        return nombre;
    }

    public String getRol() {
        return rol;
    }
}
