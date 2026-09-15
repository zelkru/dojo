<!DOCTYPE html>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="referrer" content="no-referrer">
	<title>lnch - Restablecer contraseña</title>
	<!-- Head.php is not used here: its third-party scripts could read the token from the URL -->
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">
	<link rel="stylesheet" href="./View/css/styles.css">
</head>

<body class="d-flex min-vh-100">
	<div class="px-3 rounded-3 py-4 mx-auto my-auto border" style="width: 426px;">
		<img height="100" class="d-block mx-auto" src="./View/assets/images/logo.svg" alt="Logo lnch">
		<h1 class="fs-4 my-4 text-center fw-bold">Restablecer contraseña</h1>
		<?php if ($validToken) { ?>
			<?php if ($error == 'corta') { ?>
				<div class="alert alert-danger">La contraseña debe tener al menos 8 caracteres.</div>
			<?php } else if ($error == 'distintas') { ?>
				<div class="alert alert-danger">Las contraseñas deben ser iguales.</div>
			<?php } ?>
			<form action="./?controller=Index&action=ConfirmResetPassword" method="post">
				<input type="hidden" name="token" value="<?php echo htmlspecialchars($token) ?>">
				<div class="mb-3">
					<label for="contrasena" class="form-label">Nueva contraseña</label>
					<input id="contrasena" type="password" name="contrasena" class="form-control" minlength="8" autocomplete="new-password" required>
				</div>
				<div class="mb-3">
					<label for="confirmacion" class="form-label">Repita la contraseña</label>
					<input id="confirmacion" type="password" name="confirmacion" class="form-control" minlength="8" autocomplete="new-password" required>
				</div>
				<button type="submit" class="w-100 btn btn-comedor mt-3">Guardar contraseña</button>
			</form>
		<?php } else { ?>
			<div class="alert alert-warning">El enlace no es válido o ya venció. Solicite uno nuevo.</div>
		<?php } ?>
		<a href="./" class="d-block mt-3 text-center text-decoration-none">Iniciar Sesión</a>
	</div>
</body>

</html>
