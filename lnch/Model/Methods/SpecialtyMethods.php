<?php

class SpecialtyMethods
{
	function Find($id)
	{
		$rows = $this->Query("SELECT * FROM `ESPECIALIDAD` WHERE `ID` = ?", 'i', $id);
		return $rows ? $rows[0] : null;
	}

	//An active record wins over inactive ones that share the description
	function FindByDescription($description)
	{
		$rows = $this->Query("SELECT * FROM `ESPECIALIDAD` WHERE `DESCRIPCION` = ? ORDER BY `ESTADO` DESC, `ID` LIMIT 1", 's', $description);
		return $rows ? $rows[0] : null;
	}

	function FindAll()
	{
		$rows = $this->Query("SELECT * FROM `ESPECIALIDAD`");
		return $rows ? $rows : null;
	}

	function Create(Specialty $specialty)
	{
		return $this->Save(
			"INSERT INTO `ESPECIALIDAD` (`DESCRIPCION`, `ESTADO`) VALUES (?, ?)",
			'si',
			$specialty->getDescription(),
			$specialty->getStatus()
		);
	}

	function Update(Specialty $specialty)
	{
		return $this->Save(
			"UPDATE `ESPECIALIDAD` SET `DESCRIPCION` = ?, `ESTADO` = ? WHERE `ID` = ?",
			'sii',
			$specialty->getDescription(),
			$specialty->getStatus(),
			$specialty->getId()
		);
	}

	private function Query($sql, $types = '', ...$params)
	{
		$allSpecialties = array();
		$connection = new Connection();
		$mysqli = $connection->Raw();
		$stmt = $mysqli->prepare($sql);
		if ($types != '')
			$stmt->bind_param($types, ...$params);
		$stmt->execute();
		$result = $stmt->get_result();
		while ($row = $result->fetch_assoc()) {
			$specialty = new Specialty();
			$specialty->setId($row["ID"]);
			$specialty->setDescription($row["DESCRIPCION"]);
			$specialty->setStatus($row["ESTADO"]);
			$allSpecialties[] = $specialty;
		}
		$stmt->close();
		$connection->Close();
		return $allSpecialties;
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
