<?php include_once '../layoutInterno.php';
      include_once __DIR__ . '/../../Controller/CompraController.php';

      $compras = ConsultarComprasPendientes();
?>

<!DOCTYPE html>
<html lang="es">

<?php IncludeCSS(); ?>

<body>

    <?php MostrarSidebar('registro'); ?>

    <div class="main-wrapper">

        <?php MostrarHeader(); ?>

        <div class="page-header">
            <div>
                <h1 class="page-title">Registro</h1>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card border-light shadow-sm p-4">
                    <h5 class="card-title mb-4">Datos del Abono</h5>

                    <form action="" method="POST" id="AbonoForm">

                        <?php if(isset($_POST["mensaje"])) { ?>
                        <div id="mensajeError" class="d-none" data-mensaje="<?php echo htmlspecialchars($_POST["mensaje"]); ?>"></div>
                        <?php } ?>

                        <div class="login-form-group">
                            <label for="cboCompra" class="login-form-label">Compra</label>
                            <div class="d-flex gap-2">
                                <div class="login-input-group flex-grow-1">
                                    <i class="bi bi-bag input-icon"></i>
                                    <select id="cboCompra" name="cboCompra" class="login-input">
                                        <option value="">Seleccione una compra</option>
                                        <?php foreach($compras ?? [] as $compra) { ?>
                                            <option value="<?php echo $compra['Id_Compra']; ?>">
                                                <?php echo htmlspecialchars($compra['Descripcion']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <button type="button" id="btnConsultar" class="btn btn-outline-secondary">
                                    Consultar
                                </button>
                            </div>
                        </div>

                        <div class="login-form-group">
                            <label for="txtSaldoAnterior" class="login-form-label">Saldo Anterior</label>
                            <div class="login-input-group">
                                <i class="bi bi-wallet2 input-icon"></i>
                                <input type="text" id="txtSaldoAnterior" name="txtSaldoAnterior" class="login-input bg-light" readonly>
                            </div>
                        </div>

                        <div class="login-form-group">
                            <label for="txtAbono" class="login-form-label">Abono</label>
                            <div class="login-input-group">
                                <i class="bi bi-cash input-icon"></i>
                                <input type="text" id="txtAbono" name="txtAbono" inputmode="decimal" class="login-input">
                            </div>
                        </div>

                        <button type="submit" id="btnAbonar" name="btnAbonar" class="btn-login w-100">
                            <span>Abonar</span>
                        </button>

                    </form>

                </div>
            </div>
        </div>

        <?php MostrarFooter(); ?>

    </div>

    <?php IncludeJS(); ?>
    <script src="../assets/js/registro.js"></script>

</body>

</html>
