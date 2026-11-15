<?php
// Categorías, marcas, métodos de pago, productos, presentaciones y catálogo
include_once __DIR__ . '/ConfigModel.php';

// Lista las categorías, todas o solo las activas
function ConsultarCategoriasModel($soloActivas)
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spConsultarCategorias', [(int) $soloActivas]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarCategoriasModel');
        return [];
    }
}

// Crea una categoría; devuelve -1 si el nombre ya existe
function RegistrarCategoriaModel($nombre, $descripcion)
{
    try {
        $context = Conectar();
        $fila = ProcedimientoFila($context, 'spRegistrarCategoria', [$nombre, $descripcion]);
        Cerrar($context);
        return $fila !== null;
    }
    catch (Exception $exc) {
        if ($exc -> getCode() == 1062) {
            return -1;
        }
        RegistrarError($exc, 'RegistrarCategoriaModel');
        return false;
    }
}

// Cambia nombre, descripción y estado de una categoría
function ActualizarCategoriaModel($consecutivo, $nombre, $descripcion, $estado)
{
    try {
        $context = Conectar();
        $actualizado = ProcedimientoBooleano($context, 'spActualizarCategoria', [(int) $consecutivo, $nombre, $descripcion, (int) $estado]);
        Cerrar($context);
        return $actualizado;
    }
    catch (Exception $exc) {
        if ($exc -> getCode() == 1062) {
            return -1;
        }
        RegistrarError($exc, 'ActualizarCategoriaModel');
        return false;
    }
}

// Lista las marcas, todas o solo las activas
function ConsultarMarcasModel($soloActivas)
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spConsultarMarcas', [(int) $soloActivas]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarMarcasModel');
        return [];
    }
}

// Crea una marca; devuelve -1 si el nombre ya existe
function RegistrarMarcaModel($nombre, $descripcion)
{
    try {
        $context = Conectar();
        $fila = ProcedimientoFila($context, 'spRegistrarMarca', [$nombre, $descripcion]);
        Cerrar($context);
        return $fila !== null;
    }
    catch (Exception $exc) {
        if ($exc -> getCode() == 1062) {
            return -1;
        }
        RegistrarError($exc, 'RegistrarMarcaModel');
        return false;
    }
}

// Cambia nombre, descripción y estado de una marca
function ActualizarMarcaModel($consecutivo, $nombre, $descripcion, $estado)
{
    try {
        $context = Conectar();
        $actualizado = ProcedimientoBooleano($context, 'spActualizarMarca', [(int) $consecutivo, $nombre, $descripcion, (int) $estado]);
        Cerrar($context);
        return $actualizado;
    }
    catch (Exception $exc) {
        if ($exc -> getCode() == 1062) {
            return -1;
        }
        RegistrarError($exc, 'ActualizarMarcaModel');
        return false;
    }
}

// Lista los métodos de pago, todos o solo los activos
function ConsultarMetodosPagoModel($soloActivos)
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spConsultarMetodosPago', [(int) $soloActivos]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarMetodosPagoModel');
        return [];
    }
}

// Activa o inactiva un método de pago
function ActualizarEstadoMetodoPagoModel($consecutivo, $estado)
{
    try {
        $context = Conectar();
        $actualizado = ProcedimientoBooleano($context, 'spActualizarEstadoMetodoPago', [(int) $consecutivo, (int) $estado]);
        Cerrar($context);
        return $actualizado;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ActualizarEstadoMetodoPagoModel');
        return false;
    }
}

// Todos los productos con su stock y precio mínimo, para el inventario
function ConsultarProductosAdminModel()
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spConsultarProductosAdmin');
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarProductosAdminModel');
        return [];
    }
}

// Datos de un producto con su categoría y marca
function ConsultarProductoModel($consecutivo)
{
    try {
        $context = Conectar();
        $data = ProcedimientoFila($context, 'spConsultarProducto', [(int) $consecutivo]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarProductoModel');
        return null;
    }
}

// Crea un producto y devuelve su consecutivo
function RegistrarProductoModel($categoria, $marca, $nombre, $descripcion, $imagen)
{
    try {
        $context = Conectar();
        $fila = ProcedimientoFila($context, 'spRegistrarProducto', [(int) $categoria, (int) $marca, $nombre, $descripcion, $imagen]);
        Cerrar($context);
        return $fila ? (int) $fila['Consecutivo'] : 0;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'RegistrarProductoModel');
        return 0;
    }
}

// Actualiza un producto, su estado y si es el destacado
function ActualizarProductoModel($consecutivo, $categoria, $marca, $nombre, $descripcion, $imagen, $estado, $destacado)
{
    try {
        $context = Conectar();
        $actualizado = ProcedimientoBooleano($context, 'spActualizarProducto',
            [(int) $consecutivo, (int) $categoria, (int) $marca, $nombre, $descripcion, $imagen, (int) $estado, (int) $destacado]);
        Cerrar($context);
        return $actualizado;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ActualizarProductoModel');
        return false;
    }
}

// Presentaciones de un producto, todas o solo las activas
function ConsultarVariantesModel($consecutivoProducto, $soloActivas)
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spConsultarVariantes', [(int) $consecutivoProducto, (int) $soloActivas]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarVariantesModel');
        return [];
    }
}

// Una presentación con su precio, stock y producto
function ConsultarVarianteModel($consecutivo)
{
    try {
        $context = Conectar();
        $data = ProcedimientoFila($context, 'spConsultarVariante', [(int) $consecutivo]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarVarianteModel');
        return null;
    }
}

// Crea una presentación; devuelve -1 si el SKU ya existe
function RegistrarVarianteModel($consecutivoProducto, $sku, $presentacion, $precio, $stock)
{
    try {
        $context = Conectar();
        $fila = ProcedimientoFila($context, 'spRegistrarVariante',
            [(int) $consecutivoProducto, $sku, $presentacion, (float) $precio, (int) $stock]);
        Cerrar($context);
        return $fila !== null;
    }
    catch (Exception $exc) {
        if ($exc -> getCode() == 1062) {
            return -1;
        }
        RegistrarError($exc, 'RegistrarVarianteModel');
        return false;
    }
}

// Actualiza precio, stock y datos de una presentación
function ActualizarVarianteModel($consecutivo, $sku, $presentacion, $precio, $stock, $estado)
{
    try {
        $context = Conectar();
        $actualizado = ProcedimientoBooleano($context, 'spActualizarVariante',
            [(int) $consecutivo, $sku, $presentacion, (float) $precio, (int) $stock, (int) $estado]);
        Cerrar($context);
        return $actualizado;
    }
    catch (Exception $exc) {
        if ($exc -> getCode() == 1062) {
            return -1;
        }
        RegistrarError($exc, 'ActualizarVarianteModel');
        return false;
    }
}

// Productos visibles según categoría, marca y búsqueda, por páginas
function ConsultarCatalogoModel($categoria, $marca, $busqueda, $limite = 12, $desplazamiento = 0)
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spConsultarCatalogo', [(int) $categoria, (int) $marca, $busqueda, (int) $limite, (int) $desplazamiento]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarCatalogoModel');
        return [];
    }
}

// Total de productos del filtro, para calcular las páginas
function ContarCatalogoModel($categoria, $marca, $busqueda)
{
    try {
        $context = Conectar();
        $fila = ProcedimientoFila($context, 'spContarCatalogo', [(int) $categoria, (int) $marca, $busqueda]);
        Cerrar($context);
        return $fila ? (int) $fila['Total'] : 0;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ContarCatalogoModel');
        return 0;
    }
}
