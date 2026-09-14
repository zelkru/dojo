<?php

//Single-use password reset tokens. Only the SHA-256 of a token is stored.
class PasswordResetMethods
{
	const LIFETIME_MINUTES = 30;

	//Returns a new token, replacing any earlier one of the same account
	function Create($type, $userId)
	{
		$token = bin2hex(random_bytes(32));
		$hash = hash('sha256', $token);
		$minutes = self::LIFETIME_MINUTES;

		$connection = new Connection();
		$mysqli = $connection->Raw();
		$stmt = $mysqli->prepare("REPLACE INTO `RECUPERACION` (`TIPO`, `IDUSUARIO`, `TOKEN`, `EXPIRA`)
			VALUES (?, ?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? MINUTE))");
		if (!$stmt) return null;
		$stmt->bind_param('sisi', $type, $userId, $hash, $minutes);
		$success = $stmt->execute();
		$stmt->close();
		$connection->Close();
		return $success ? $token : null;
	}

	//Returns ['TIPO' => ..., 'IDUSUARIO' => ...] for a live token, or null
	function Find($token)
	{
		$hash = hash('sha256', $token);

		$connection = new Connection();
		$mysqli = $connection->Raw();
		$stmt = $mysqli->prepare("SELECT `TIPO`, `IDUSUARIO` FROM `RECUPERACION` WHERE `TOKEN` = ? AND `EXPIRA` > UTC_TIMESTAMP()");
		if (!$stmt) return null;
		$stmt->bind_param('s', $hash);
		$stmt->execute();
		$row = $stmt->get_result()->fetch_assoc();
		$stmt->close();
		$connection->Close();
		return $row;
	}

	//True for exactly one caller per token, so a token cannot be used twice
	function Consume($token)
	{
		$hash = hash('sha256', $token);

		$connection = new Connection();
		$mysqli = $connection->Raw();
		$stmt = $mysqli->prepare("DELETE FROM `RECUPERACION` WHERE `TOKEN` = ? AND `EXPIRA` > UTC_TIMESTAMP()");
		if (!$stmt) return false;
		$stmt->bind_param('s', $hash);
		$stmt->execute();
		$consumed = $stmt->affected_rows === 1;
		$stmt->close();
		$connection->Close();
		return $consumed;
	}
}
