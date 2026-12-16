// Maneja la búsqueda, filtros, orden y páginas de las tablas del panel
$(function () {

    // Lee el dato de una celda para filtrar y ordenar
    function valorDeCelda($celda) {
        var valorGuardado = $celda.attr('data-valor');
        return (valorGuardado !== undefined ? valorGuardado : $celda.text()).toString().trim();
    }

    // Prepara cada tabla por separado
    $('table.tabla-datos').each(function () {
        var $tabla = $(this);
        var idTabla = '#' + this.id;
        var $cuerpo = $tabla.children('tbody');
        var filasPorPagina = parseInt($tabla.data('pagina'), 10) || 12;
        // Guarda las filas que tienen datos
        var filas = $cuerpo.children('tr').filter(function () {
            return $(this).children('td[colspan]').length === 0;
        }).toArray();
        var orden = { columna: -1, direccion: 1 };
        var paginaActual = 1;
        var $pestanas = $('.pestanas-estado[data-tabla="' + idTabla + '"]');
        var estadoMostrado = 'activo';

        // Pone la flechita en las columnas que se pueden ordenar
        $tabla.find('thead th[data-orden]').each(function () {
            $(this).addClass('ordenable').attr('tabindex', 0).append(' <i class="ti ti-arrows-sort ord"></i>');
        });

        // Crea el total y los botones de página debajo de la tabla
        var $pie = $('<div class="tabla-pie"><span class="tabla-info"></span><div class="tabla-paginas"></div></div>');
        $tabla.closest('.l-card').append($pie);

        // Trae los buscadores y filtros de esta tabla
        function controlesDeFiltro() {
            return $('.ft[data-tabla="' + idTabla + '"]');
        }

        // Revisa si la fila está inactiva
        function esInactiva(fila) {
            var columnaEstado = $pestanas.data('col');
            return /^inactiv/i.test(valorDeCelda($(fila).children('td').eq(columnaEstado)));
        }

        // Revisa si la fila va en la pestaña que está abierta
        function coincideConEstado(fila) {
            return $pestanas.length === 0 || esInactiva(fila) === (estadoMostrado === 'inactivo');
        }

        // Revisa si la fila cumple con lo que se buscó o filtró
        function cumpleFiltros(fila) {
            var $fila = $(fila);
            var cumple = true;

            controlesDeFiltro().each(function () {
                var $control = $(this);
                var textoFiltro = ($control.val() || '').toString().trim();

                if (textoFiltro === '') {
                    return;
                }

                var columna = $control.data('col');

                // Busca el texto del buscador en toda la fila
                if (columna === undefined) {
                    if ($fila.text().toLowerCase().indexOf(textoFiltro.toLowerCase()) === -1) {
                        cumple = false;
                    }
                    return;
                }

                var valorCelda = valorDeCelda($fila.children('td').eq(columna));
                // Filtra las fechas por rango y lo demás por valor exacto
                var rango = $control.data('rango');

                if (rango === 'desde') {
                    if (valorCelda.slice(0, 10) < textoFiltro) { cumple = false; }
                }
                else if (rango === 'hasta') {
                    if (valorCelda.slice(0, 10) > textoFiltro) { cumple = false; }
                }
                else if (valorCelda !== textoFiltro) {
                    cumple = false;
                }
            });

            return cumple;
        }

        // Prepara el dato para compararlo como número o como texto
        function claveDeOrden(fila, columna, tipo) {
            var valorCelda = valorDeCelda($(fila).children('td').eq(columna));

            if (tipo === 'numero') {
                return parseFloat(valorCelda.replace(/[^0-9.\-]/g, '').replace(/^\.$/, '')) || 0;
            }
            return valorCelda.toLowerCase();
        }

        // Ordena la tabla por la columna escogida
        function ordenarFilas() {
            var tipo = $tabla.find('thead th').eq(orden.columna).data('orden');

            filas = filas.map(function (fila, posicion) {
                return { fila: fila, posicion: posicion };
            }).sort(function (primero, segundo) {
                var claveA = claveDeOrden(primero.fila, orden.columna, tipo);
                var claveB = claveDeOrden(segundo.fila, orden.columna, tipo);
                var diferencia = (typeof claveA === 'number') ? claveA - claveB : claveA.localeCompare(claveB, 'es', { numeric: true });
                return diferencia !== 0 ? diferencia * orden.direccion : primero.posicion - segundo.posicion;
            }).map(function (elemento) {
                return elemento.fila;
            });

            $cuerpo.append(filas);
        }

        // Actualiza cuántos hay activos e inactivos
        function actualizarContadoresDePestanas() {
            var inactivos = filas.filter(esInactiva).length;
            $pestanas.find('button[data-estado="activo"] .badge').text(filas.length - inactivos);
            $pestanas.find('button[data-estado="inactivo"] .badge').text(inactivos);
        }

        // Cambia la flechita para ver cómo está ordenada
        function actualizarIconosDeOrden() {
            $tabla.find('thead th.ordenable').each(function () {
                var $icono = $(this).find('i.ord');
                var esColumnaOrdenada = $tabla.find('thead th').index(this) === orden.columna;
                var claseIcono = 'ti-arrows-sort';

                if (esColumnaOrdenada) {
                    claseIcono = orden.direccion === 1 ? 'ti-sort-ascending' : 'ti-sort-descending';
                }

                $(this).toggleClass('orden-activo', esColumnaOrdenada);
                $icono.attr('class', 'ti ord ' + claseIcono);
            });
        }

        // Crea un botón de página
        function crearBotonDePagina(contenido, destino, esActual, deshabilitado) {
            return $('<button type="button" class="btn btn-sm"></button>').html(contenido)
                .toggleClass('btn-primary', !!esActual)
                .toggleClass('btn-outline-secondary', !esActual)
                .prop('disabled', !!deshabilitado)
                .data('pagina', destino);
        }

        // Pone los botones de página, y si son muchas usa puntos suspensivos
        function dibujarPaginacion(totalPaginas) {
            var $paginas = $pie.find('.tabla-paginas').empty();

            if (totalPaginas <= 1) {
                return;
            }

            $paginas.append(crearBotonDePagina('<i class="ti ti-chevron-left"></i>', paginaActual - 1, false, paginaActual === 1));

            for (var numero = 1; numero <= totalPaginas; numero++) {
                var estaLejos = totalPaginas > 7 && numero !== 1 && numero !== totalPaginas && Math.abs(numero - paginaActual) > 1;

                if (estaLejos) {
                    if (numero === 2 || numero === totalPaginas - 1) {
                        $paginas.append('<span class="px-1 text-secondary">...</span>');
                    }
                    continue;
                }
                $paginas.append(crearBotonDePagina(numero, numero, numero === paginaActual, false));
            }

            $paginas.append(crearBotonDePagina('<i class="ti ti-chevron-right"></i>', paginaActual + 1, false, paginaActual === totalPaginas));
        }

        // Vuelve a armar la tabla cada vez que algo cambia
        function dibujar() {
            if (orden.columna >= 0) {
                ordenarFilas();
            }

            var filasDelEstado = filas.filter(coincideConEstado);
            var filasVisibles = filasDelEstado.filter(cumpleFiltros);
            var totalPaginas = Math.max(1, Math.ceil(filasVisibles.length / filasPorPagina));

            if ($pestanas.length) {
                actualizarContadoresDePestanas();
            }
            if (paginaActual > totalPaginas) {
                paginaActual = totalPaginas;
            }

            var primeraFila = (paginaActual - 1) * filasPorPagina;
            var ultimaFila = primeraFila + filasPorPagina;

            $(filas).addClass('fila-oculta');
            $(filasVisibles.slice(primeraFila, ultimaFila)).removeClass('fila-oculta');

            $cuerpo.children('tr.sin-resultados').remove();
            if (filasVisibles.length === 0 && filas.length > 0) {
                var totalColumnas = $tabla.find('thead th').length;
                $cuerpo.append('<tr class="sin-resultados"><td colspan="' + totalColumnas + '" class="text-center text-secondary py-5"><i class="ti ti-filter-off fs-3 d-block mb-2"></i>No hay resultados con esos filtros.</td></tr>');
            }

            actualizarIconosDeOrden();

            $pie.toggle(filas.length > 0);
            $pie.find('.tabla-info').text(filasVisibles.length === 0 ? '0 resultados' :
                'Mostrando ' + (primeraFila + 1) + ' a ' + Math.min(ultimaFila, filasVisibles.length) + ' de ' + filasVisibles.length +
                (filasVisibles.length !== filasDelEstado.length ? ' (filtrado de ' + filasDelEstado.length + ')' : ''));

            dibujarPaginacion(totalPaginas);
        }

        // Cambia de página
        $pie.on('click', '.tabla-paginas button', function () {
            paginaActual = $(this).data('pagina');
            dibujar();
        });

        // Ordena al tocar el título de una columna, y al repetir lo invierte
        $tabla.on('click keydown', 'thead th.ordenable', function (evento) {
            var esTeclaDeActivacion = evento.which === 13 || evento.which === 32;

            if (evento.type === 'keydown' && !esTeclaDeActivacion) {
                return;
            }

            evento.preventDefault();
            var columna = $tabla.find('thead th').index(this);
            orden = { columna: columna, direccion: orden.columna === columna ? -orden.direccion : 1 };
            paginaActual = 1;
            dibujar();
        });

        // Cambia entre Activos e Inactivos
        $pestanas.on('click', 'button', function () {
            $pestanas.find('button').removeClass('active');
            $(this).addClass('active');
            estadoMostrado = $(this).data('estado');
            paginaActual = 1;
            dibujar();
        });

        // Vuelve a la primera página al buscar o filtrar
        $(document).on('input change', '.ft[data-tabla="' + idTabla + '"]', function () {
            paginaActual = 1;
            dibujar();
        });

        // Quita todos los filtros con el botón Limpiar
        $(document).on('click', '.limpiar-filtros[data-tabla="' + idTabla + '"]', function () {
            controlesDeFiltro().val('');
            $pestanas.find('button').removeClass('active').filter('[data-estado="activo"]').addClass('active');
            estadoMostrado = 'activo';
            paginaActual = 1;
            dibujar();
        });

        dibujar();
    });
});
