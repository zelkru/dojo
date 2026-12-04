package cr.technocr.seguridad;

import org.springframework.context.annotation.Bean;
import org.springframework.context.annotation.Configuration;
import org.springframework.dao.EmptyResultDataAccessException;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.security.config.annotation.web.builders.HttpSecurity;
import org.springframework.security.core.userdetails.UserDetailsService;
import org.springframework.security.core.userdetails.UsernameNotFoundException;
import org.springframework.security.crypto.bcrypt.BCryptPasswordEncoder;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.security.web.SecurityFilterChain;

/** Autenticacion contra V_USUARIO_LOGIN y permisos por rol. */
@Configuration
public class SeguridadConfig {

    @Bean
    SecurityFilterChain filtros(HttpSecurity http) throws Exception {
        http.authorizeHttpRequests(a -> a
                .requestMatchers("/login", "/webjars/**", "/estilos.css", "/lineas.js", "/tema.js", "/error").permitAll()
                .requestMatchers("/auditoria").hasRole("ADMIN")
                .requestMatchers("/facturas/*/anular", "/productos/precio").hasRole("ADMIN")
                .requestMatchers("/facturas/nueva", "/facturas/*/abono", "/clientes/nuevo",
                        "/clientes/editar").hasAnyRole("ADMIN", "VENDEDOR")
                .requestMatchers("/compras/**", "/inventario/**", "/productos/nuevo", "/categorias/nueva",
                        "/productos/editar", "/categorias/editar", "/proveedores/nuevo", "/proveedores/editar").hasAnyRole("ADMIN", "BODEGUERO")
                .anyRequest().authenticated())
            .formLogin(f -> f.loginPage("/login").defaultSuccessUrl("/", true).permitAll())
            .logout(l -> l.logoutSuccessUrl("/login?salida").permitAll())
            .exceptionHandling(e -> e.accessDeniedPage("/denegado"));
        return http.build();
    }

    @Bean
    PasswordEncoder codificador() {
        return new BCryptPasswordEncoder();
    }

    @Bean
    UserDetailsService usuarios(JdbcTemplate jdbc) {
        return username -> {
            try {
                return jdbc.queryForObject(
                        "SELECT ID_USUARIO, USERNAME, PASSWORD_HASH, NOMBRE_COMPLETO, ROL, ESTADO "
                                + "FROM TECHNO_OWN.V_USUARIO_LOGIN WHERE USERNAME = ?",
                        (rs, i) -> new UsuarioSesion(rs.getLong(1), rs.getString(2), rs.getString(3),
                                rs.getString(4), rs.getString(5), "A".equals(rs.getString(6))),
                        username);
            } catch (EmptyResultDataAccessException e) {
                throw new UsernameNotFoundException(username);
            }
        };
    }
}
