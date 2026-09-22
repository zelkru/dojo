package dev.zelkru.suculentas.repository;

import dev.zelkru.suculentas.domain.Suculenta;
import java.util.List;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

@Repository
public interface SuculentaRepository extends JpaRepository<Suculenta, Integer> {

    // Consulta derivada que devuelve solo las suculentas activas.
    public List<Suculenta> findByActivoTrue();
}
