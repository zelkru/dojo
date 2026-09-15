<?php

class EmailController
{
	function PasswordResetEmail($recipient, $token, $name, $lastName)
	{
		//Built from APP_URL, never from the Host header of the request
		$query = http_build_query(array('controller' => 'Index', 'action' => 'ResetPasswordView', 'token' => $token));
		$link = rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/') . '/?' . $query;

		$messageBody = '
				<div style="color: #222; font-family: sans-serif">
				<h1>Recuperación de contraseña</h1>
				<p>' . htmlspecialchars($name . ' ' . $lastName) . '</p>
				<p><a href="' . htmlspecialchars($link) . '">Elegir una contraseña nueva</a></p>
				<p>El enlace vence en 30 minutos y solo se puede usar una vez. Si usted no lo pidió, ignore este correo.</p>
				</div>
		';
		$headers = 'From: lnch <noreply@lnch.local>' . "\r\n";
		$headers .= 'MIME-Version: 1.0' . "\r\n";
		$headers .= 'Content-type: text/html; charset=utf-8' . "\r\n";

		return @mail($recipient, '=?UTF-8?B?' . base64_encode('Recuperación de contraseña') . '?=', $messageBody, $headers);
	}

	function IndividualEmail($recipient, $subject, $password, $name = null, $lastName = null)
	{
		$messageBody = '
				<div style="color: #222; font-family: sans-serif; font-size: 1.2rem">
				<br><h1 style="margin: 0; text-align: center; font-size: 2rem !important; ">' . $subject . '</h1>
				<h2 style="text-align: center; font-size: 1.4rem !important; font-weight: 400">' . $name . ' ' . $lastName . '</h2><br>
				<span>Usuario:<span>
				<span text-decoration: none; font-weight: 400;">' . $recipient . '</span><br><br>
				<span style="">Contraseña: <span>
				<span>' . $password . '</span><br><br>
				<span>Iniciar sesión: </span><br>
				<span><a href="' . getenv('APP_URL') . '">' . getenv('APP_URL') . '</a></span>
				</div>
		';
		$headers = 'From: lnch' . "\r\n" .
			'Reply-To: lnch' . "\r\n";
		$headers .= 'MIME-Version: 1.0' . "\r\n";
		$headers .= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";

		return @mail($recipient, $subject, $messageBody, $headers);
	}
}