/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Classes/Class.java to edit this template
 */
package dev.zelkru.tix.model.servicio;

/**
 *
 * @author zelkru
 */

import dev.zelkru.tix.model.Compra;
import dev.zelkru.tix.model.Evento;
import dev.zelkru.tix.model.Usuario;
import dev.zelkru.tix.repository.CompraRepository;
import dev.zelkru.tix.repository.EventoRepository;
import dev.zelkru.tix.repository.UsuarioRepository;
import jakarta.transaction.Transactional;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Service;

import java.time.LocalDateTime;
import java.util.List;

@Service
public class EventoServiceImpl implements IEventoService {

    private final EventoRepository eventoRepo;
    private final UsuarioRepository usuarioRepo;
    private final CompraRepository compraRepo;

    @Autowired
    public EventoServiceImpl(EventoRepository eventoRepo, 
                           UsuarioRepository usuarioRepo, 
                           CompraRepository compraRepo) {
        this.eventoRepo = eventoRepo;
        this.usuarioRepo = usuarioRepo;
        this.compraRepo = compraRepo;
    }

    @Override
    public List<Evento> listarTodos() {
        return eventoRepo.findAll();
    }

    @Override
    @Transactional
    public Evento guardar(Evento evento) {
        if (evento.getId() == null) {
            if (evento.getBoletosDisponibles() == null) {
                evento.setBoletosDisponibles(evento.getCapacidad());
            }
            return eventoRepo.save(evento);
        }

        // Edicion: el formulario no envia boletosDisponibles ni las compras. Guardar
        // el objeto recibido devolveria los boletos vendidos y borraria las compras
        // (orphanRemoval), asi que se actualiza la fila existente, con el mismo
        // bloqueo que usa la compra.
        Evento actual = eventoRepo.findByIdForUpdate(evento.getId())
                .orElseThrow(() -> new RuntimeException("Evento no encontrado con id: " + evento.getId()));
        actual.setNombre(evento.getNombre());
        actual.setDescripcion(evento.getDescripcion());
        actual.setLugar(evento.getLugar());
        actual.setFecha(evento.getFecha());
        actual.setCapacidad(evento.getCapacidad());
        actual.setPrecio(evento.getPrecio());
        int vendidos = compraRepo.boletosVendidos(actual.getId());
        actual.setBoletosDisponibles(Math.max(0, actual.getCapacidad() - vendidos));
        return actual;
    }

    @Override
    public Evento buscarPorId(Integer id) {
        return eventoRepo.findById(id).orElse(null);
    }

    @Override
    @Transactional
    public void eliminar(Integer id) {
        try {
            Evento evento = eventoRepo.findById(id)
                .orElseThrow(() -> new RuntimeException("Evento no encontrado con id: " + id));
            eventoRepo.delete(evento);
            
            // Resetear el contador de auto-incremento
            eventoRepo.resetAutoIncrement();
        } catch (Exception e) {
            throw new RuntimeException("Error al eliminar el evento: " + e.getMessage());
        }
    }

    @Override
    @Transactional
    // public synchronized boolean comprarBoletos(Integer eventoId, Integer cantidad, Integer usuarioId) {
        public synchronized boolean comprarBoletos(Integer eventoId, Integer cantidad, String emailUsuario) {
        Evento evento = eventoRepo.findByIdForUpdate(eventoId).orElse(null);
        Usuario usuario = usuarioRepo.findByEmail(emailUsuario).orElse(null);
        
        if(evento == null || usuario == null || cantidad <= 0) {
            return false;
        }
        
        if(evento.getBoletosDisponibles() >= cantidad) {
            // Actualizar disponibilidad
            evento.setBoletosDisponibles(evento.getBoletosDisponibles() - cantidad);
            eventoRepo.save(evento);
            
            // Registrar compra
            Compra compra = new Compra();
            compra.setEvento(evento);
            compra.setUsuario(usuario);
            compra.setCantidad(cantidad);
            compra.setFechaCompra(LocalDateTime.now());
            compra.setTotal(cantidad * evento.getPrecio());
            compraRepo.save(compra);
            
            return true;
        }
        return false;
    }
}