<?php include_once '../layout.php';
      include_once $_SERVER['DOCUMENT_ROOT'] . '/lse/Controller/CasasController.php';

      $datos = ConsultarCasasDisponibles();
?>

<!DOCTYPE html>
<html lang="es">

<?php IncludeCSS(); ?>

<body class="bg-light">

    <?php MostrarHeader(); ?>

    <main class="container py-5">
        <div class="tarjeta-formulario w-100 mx-auto p-4 p-md-5 mb-4 bg-white rounded-3 shadow-sm">
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-key me-2"></i>Alquiler de casas</h1>
            <p class="text-muted mb-4">Seleccione una casa disponible e ingrese el usuario que realiza el alquiler.</p>

            <?php if(isset($_POST["mensaje"])) { ?>

                <div class="alert alert-danger"><?php echo $_POST["mensaje"]; ?></div>

            <?php } ?>

            <?php if($datos === null) { ?>

                <div class="alert alert-danger">No se pudo consultar la información de las casas.</div>

            <?php } else { ?>

                <form action="" method="POST" id="formAlquiler">

                    <div class="mb-3">
                        <label for="IdCasa" class="form-label"><i class="bi bi-house-door me-2"></i>Casa</label>
                        <select id="IdCasa" name="IdCasa" class="form-select">
                            <option value="">Seleccione una casa</option>
                            <?php foreach($datos as $casa) { ?>
                                <option value="<?php echo $casa['IdCasa']; ?>"><?php echo htmlspecialchars($casa['DescripcionCasa']); ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="PrecioCasa" class="form-label"><i class="bi bi-cash-stack me-2"></i>Precio mensual</label>
                        <input type="text" id="PrecioCasa" class="form-control" readonly tabindex="-1">
                        <div id="errorPrecio" class="text-danger small mt-1"></div>
                    </div>

                    <div class="mb-4">
                        <label for="UsuarioAlquiler" class="form-label"><i class="bi bi-person me-2"></i>Usuario del alquiler</label>
                        <input type="text" id="UsuarioAlquiler" name="UsuarioAlquiler" class="form-control" maxlength="30">
                    </div>

                    <button type="submit" id="btnAlquilar" name="btnAlquilar" class="btn btn-primary"><i class="bi bi-check2-circle me-2"></i>Alquilar</button>

                </form>

            <?php } ?>
        </div>
    </main>

    <?php MostrarFooter(); ?>

    <?php IncludeJS(); ?>
    <script src="../assets/js/alquilerCasas.js"></script>

</body>

</html>
