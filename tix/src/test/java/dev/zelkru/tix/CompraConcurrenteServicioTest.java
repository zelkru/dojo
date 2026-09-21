package dev.zelkru.tix;

import dev.zelkru.tix.model.Compra;
import dev.zelkru.tix.model.Evento;
import dev.zelkru.tix.model.Rol;
import dev.zelkru.tix.model.Usuario;
import dev.zelkru.tix.model.servicio.IEventoService;
import dev.zelkru.tix.repository.CompraRepository;
import dev.zelkru.tix.repository.EventoRepository;
import dev.zelkru.tix.repository.UsuarioRepository;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.context.SpringBootTest;

import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.List;
import java.util.UUID;
import java.util.concurrent.CyclicBarrier;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.Future;
import java.util.concurrent.TimeUnit;

import static org.junit.jupiter.api.Assertions.assertEquals;

/**
 * Complemento de TC-13 sin navegador: muchas compras que arrancan a la vez sobre el
 * mismo evento. Dos clics de Selenium casi nunca se solapan dentro de la transaccion;
 * aqui todos los hilos entran juntos al servicio.
 *
 * Requiere MySQL disponible segun application.properties.
 */
@SpringBootTest
class CompraConcurrenteServicioTest {

    private static final int BOLETOS = 5;
    private static final int COMPRADORES = 20;

    @Autowired
    private IEventoService eventoService;

    @Autowired
    private UsuarioRepository usuarioRepository;

    @Autowired
    private EventoRepository eventoRepository;

    @Autowired
    private CompraRepository compraRepository;

    @Test
    void comprasSimultaneasNuncaVendenMasQueLaDisponibilidad() throws Exception {
        Usuario usuario = new Usuario();
        usuario.setNombre("Usuario concurrencia");
        usuario.setEmail("concurrencia." + UUID.randomUUID() + "@ticketr.test");
        usuario.setPassword("sin-login");
        usuario.setRol(Rol.USUARIO);
        usuario = usuarioRepository.save(usuario);

        Evento evento = new Evento();
        evento.setNombre("Concurrencia de servicio");
        evento.setDescripcion("Evento sembrado por CompraConcurrenteServicioTest.");
        evento.setLugar("Automatizacion");
        evento.setFecha(LocalDateTime.now().plusDays(7));
        evento.setCapacidad(BOLETOS);
        evento.setBoletosDisponibles(BOLETOS);
        evento.setPrecio(10000.0);
        evento = eventoRepository.save(evento);

        Integer eventoId = evento.getId();
        String email = usuario.getEmail();
        ExecutorService pool = Executors.newFixedThreadPool(COMPRADORES);
        try {
            CyclicBarrier salida = new CyclicBarrier(COMPRADORES);
            List<Future<Boolean>> resultados = new ArrayList<>();
            for (int i = 0; i < COMPRADORES; i++) {
                resultados.add(pool.submit(() -> {
                    salida.await(10, TimeUnit.SECONDS);
                    return eventoService.comprarBoletos(eventoId, 1, email);
                }));
            }
            int exitosas = 0;
            for (Future<Boolean> resultado : resultados) {
                if (resultado.get(60, TimeUnit.SECONDS)) {
                    exitosas++;
                }
            }

            assertEquals(BOLETOS, exitosas);
            assertEquals(0, eventoRepository.findById(eventoId).orElseThrow().getBoletosDisponibles());
            assertEquals(BOLETOS, comprasDe(eventoId).size());
        } finally {
            pool.shutdownNow();
            comprasDe(eventoId).forEach(c -> compraRepository.deleteById(c.getId()));
            eventoRepository.deleteById(eventoId);
            usuarioRepository.deleteById(usuario.getId());
        }
    }

    private List<Compra> comprasDe(Integer eventoId) {
        return compraRepository.findAll().stream()
                .filter(c -> c.getEvento() != null && eventoId.equals(c.getEvento().getId()))
                .toList();
    }
}
