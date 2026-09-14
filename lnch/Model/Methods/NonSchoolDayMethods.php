<?php

//Non-school days repeat every year, so FECHA is stored as "m-d"
class NonSchoolDayMethods
{
	function FindByDate($date)
	{
		$rows = $this->Query("SELECT * FROM `DIANOLECTIVO` WHERE `FECHA` = ? AND `ESTADO` = 1 LIMIT 1", 's', $date);
		return $rows ? $rows[0] : null;
	}

	function FindAll()
	{
		$rows = $this->Query("SELECT * FROM `DIANOLECTIVO`");
		return $rows ? $rows : null;
	}

	function Create(NonSchoolDay $nonSchoolDay)
	{
		return $this->Save(
			"INSERT INTO `DIANOLECTIVO` (`FECHA`, `NOMBRE`, `ESTADO`) VALUES (?, ?, ?)",
			'ssi',
			$nonSchoolDay->getDate(),
			$nonSchoolDay->getName(),
			$nonSchoolDay->getStatus()
		);
	}

	function Update(NonSchoolDay $nonSchoolDay)
	{
		return $this->Save(
			"UPDATE `DIANOLECTIVO` SET `FECHA` = ?, `NOMBRE` = ?, `ESTADO` = ? WHERE `ID` = ?",
			'ssii',
			$nonSchoolDay->getDate(),
			$nonSchoolDay->getName(),
			$nonSchoolDay->getStatus(),
			$nonSchoolDay->getId()
		);
	}

	function Delete(NonSchoolDay $nonSchoolDay)
	{
		return $this->Save("DELETE FROM `DIANOLECTIVO` WHERE `ID` = ?", 'i', $nonSchoolDay->getId());
	}

	private function Query($sql, $types = '', ...$params)
	{
		$allNonSchoolDays = array();
		$connection = new Connection();
		$mysqli = $connection->Raw();
		$stmt = $mysqli->prepare($sql);
		if ($types != '')
			$stmt->bind_param($types, ...$params);
		$stmt->execute();
		$result = $stmt->get_result();
		while ($row = $result->fetch_assoc()) {
			$nonSchoolDay = new NonSchoolDay();
			$nonSchoolDay->setId($row["ID"]);
			$nonSchoolDay->setDate($row["FECHA"]);
			$nonSchoolDay->setName($row["NOMBRE"]);
			$nonSchoolDay->setStatus($row["ESTADO"]);
			$allNonSchoolDays[] = $nonSchoolDay;
		}
		$stmt->close();
		$connection->Close();
		return $allNonSchoolDays;
	}

	private function Save($sql, $types, ...$params)
	{
		$connection = new Connection();
		$mysqli = $connection->Raw();
		$stmt = $mysqli->prepare($sql);
		$stmt->bind_param($types, ...$params);
		$success = $stmt->execute();
		$stmt->close();
		$connection->Close();
		return $success;
	}
}
