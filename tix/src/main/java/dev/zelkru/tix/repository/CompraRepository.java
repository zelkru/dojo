/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Classes/Class.java to edit this template
 */
package dev.zelkru.tix.repository;

/**
 *
 * @author zelkru
 */

import dev.zelkru.tix.model.Compra;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

import java.util.List;

public interface CompraRepository extends JpaRepository<Compra, Integer> {
    List<Compra> findByUsuarioId(Integer usuarioId);
    List<Compra> findByUsuarioEmailOrderByFechaCompraDesc(String email);
    List<Compra> findByUsuarioEmailIgnoreCaseOrderByFechaCompraDesc(String email);
    List<Compra> findAllByOrderByFechaCompraDesc();

    @Query("select coalesce(sum(c.cantidad), 0) from Compra c where c.evento.id = :eventoId")
    int boletosVendidos(@Param("eventoId") Integer eventoId);
}
