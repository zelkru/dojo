<?php

class SectionMethods
{
	function Find($id)
	{
		$rows = $this->Query("SELECT * FROM `SECCION` WHERE `ID` = ?", 'i', $id);
		return $rows ? $rows[0] : null;
	}

	//An active record wins over inactive ones that share the description
	function FindByDescription($description)
	{
		$rows = $this->Query("SELECT * FROM `SECCION` WHERE `DESCRIPCION` = ? ORDER BY `ESTADO` DESC, `ID` LIMIT 1", 's', $description);
		return $rows ? $rows[0] : null;
	}

	function FindAll()
	{
		$rows = $this->Query("SELECT * FROM `SECCION`");
		return $rows ? $rows : null;
	}

	function Create(Section $section)
	{
		return $this->Save(
			"INSERT INTO `SECCION` (`DESCRIPCION`, `ESTADO`) VALUES (?, ?)",
			'si',
			$section->getDescription(),
			$section->getStatus()
		);
	}

	function Update(Section $section)
	{
		return $this->Save(
			"UPDATE `SECCION` SET `DESCRIPCION` = ?, `ESTADO` = ? WHERE `ID` = ?",
			'sii',
			$section->getDescription(),
			$section->getStatus(),
			$section->getId()
		);
	}

	private function Query($sql, $types = '', ...$params)
	{
		$allSections = array();
		$connection = new Connection();
		$mysqli = $connection->Raw();
		$stmt = $mysqli->prepare($sql);
		if ($types != '')
			$stmt->bind_param($types, ...$params);
		$stmt->execute();
		$result = $stmt->get_result();
		while ($row = $result->fetch_assoc()) {
			$section = new Section();
			$section->setId($row["ID"]);
			$section->setDescription($row["DESCRIPCION"]);
			$section->setStatus($row["ESTADO"]);
			$allSections[] = $section;
		}
		$stmt->close();
		$connection->Close();
		return $allSections;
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
