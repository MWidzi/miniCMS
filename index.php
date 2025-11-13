<?php
try{
	$counter = 0;

	$okToQuery = true;

	$db = new PDO('sqlite:painDB_backup.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

	$postKeys = str_replace("_", " ", array_keys($_POST));
	$postVals = [];

	$sql='SELECT * FROM studenci /*WHERE "Data Urodzenia" < 1174856184*/';
	$result = $db->query($sql);

	$tempForKeys = $result->fetch(PDO::FETCH_ASSOC);

	$dbKeys = array_keys($tempForKeys);

	$tableName = 'studenci';

	$notNullColumns = [];

	$queryType;

	$query = "";

	$currentId;

	// Query aby dostac metadata uzywajac PRAGMY 
	$stmt = $db->query("PRAGMA table_info($tableName)");
	$columns = $stmt->fetchAll();

	// Szukanie kolumn z NOT NULL 
	foreach ($columns as $column)
	{
		if ($column['notnull'] == 1)
		{
			$notNullColumns[] = str_replace(" ", "_", $column['name']);
		}

		// usuwanie primary key z kolumn 
		if($column['pk'] == 1)
		{
			if(isset($_GET["action"]))
			{
				unset($dbKeys[array_search($column['name'], $dbKeys)]);
				$dbKeys = array_values($dbKeys);
			}
			unset($columns[array_search($column, $column)]);
		}
	}
	
	// usuwanie pustych wartosci i sprawdzenie czy wymagane pola sa podane
	foreach ($_POST as $value)
	{
		if($value == "" || !isset($value))
		{
			if (in_array($postKeys[$counter], $notNullColumns))
			{
				echo "Wymagane pole $postKeys[$counter] niepodane!!!!!<br>";
				$okToQuery = false;
			}
			else
			{
				unset($postKeys[$counter]);
				unset($columns[$counter]);
			}
		}
		elseif($value == "edit" || $value == "add" || $value == "delete")
		{
			unset($postKeys[$counter]);
			$queryType = $value;
		}
		else
		{
			$postVals[] = $value;
		}
		$counter++;
	}
	//usuwanie pustych kluczy 
	$postKeys = array_values($postKeys);
	$columns = array_values($columns);

	//w przypadku delete jest w GETcie 
	if(isset($_GET['action']))
	{
		if($_GET['action'] == 'delete')
			$queryType = 'delete';
	}

	if(isset($queryType) && $okToQuery)
	{
		//ustawienie query na dodawanie do bazy
		if($queryType == "add")
		{
			$query = "INSERT INTO studenci (";

			for($i = 0; $i < count($postKeys) - 1; $i++)
			{
				$query .= '"' . $postKeys[$i] . '", ';
			}

			$query .= '"' . $postKeys[count($postKeys) - 1] . '") VALUES (';

			for($i = 0; $i < count($postVals) - 1; $i++)
			{
				if($postKeys[$i] == "Data Urodzenia")
					$query .= '"' . strtotime($postVals[$i]) . '", ';
				else
					$query .= '"' . $postVals[$i] . '", ';
			}

			$query .= '"' . $postVals[count($postVals) - 1] . '");';
		}
		//ustawienie query na edycje rekordu 
		else if($queryType == "edit")
		{
			$query = "UPDATE studenci SET ";

			for($i = 1; $i < count($postKeys) - 1; $i++)
			{
				$query .= '"' . $postKeys[$i] . '" = '; 

				if($postKeys[$i] == "Data Urodzenia") {
					$dt = DateTime::createFromFormat('d F Y', $postVals[$i], new DateTimeZone('UTC'));
					if ($dt === false) {
						$timestamp = 0;
					} else {
						$timestamp = $dt->getTimestamp();
					}
					$query .= '\'' . $timestamp;
				}
				else
					$query .= '\'' . $postVals[$i];
				
				$query .= '\', ';
			}

			$query .= '"' . $postKeys[count($postKeys) - 1] . '" = \'' . $postVals[count($postVals) - 1] . '\' WHERE "ID" = ' . $_POST["id"];
		}
		//ustawienie query na usuwanie rekordu 
		else if($queryType == "delete")
		{
			$query = 'DELETE FROM studenci WHERE "ID" = ' . $_GET["id"];
		}

		
		//wykonanie ustawionego query oraz przeladowanie strony z czystym url 
		if(isset($query))
		{
			$db->query($query);
			$cleanUrl = strtok($_SERVER["REQUEST_URI"], '?');
			header("Location: $cleanUrl");
		}
		else
		{
			echo "Błąd, zły query type";
		}
	}

	if(!isset($_GET["action"]) || $_GET["action"] == "delete")
	{	
		$counter = 0;
		//wyswietlanie tablicy bazy 
		echo '<table border="1">';
		foreach($result as $row) {
			echo '<tr>';
			foreach($row as $column)
			{
				if($counter == 0)
				{
					$currentId = $column;
					echo "<td>" . $column . "</td>";
				}
				else if($dbKeys[$counter] == "Data Urodzenia")
					echo "<td>" . gmdate("d F Y", $column) . "</td>";
				else
					echo "<td>" . $column . "</td>";
				$counter++;
			}
			echo '<td><button onclick="location.href = \'./index.php?action=edit&id=' . $currentId . '\';">edit</button>';
			echo '<button onclick="location.href = \'./index.php?action=delete&id=' . $currentId . '\';">delete</button></td>';
			echo '</tr>';		
			$counter = 0;
		}
		echo "</table>";
		echo '<button onclick="location.href = \'./index.php?action=add\';">add</button>';
	}
	else
	{
		//przechwycenie edycji aby ustawić defaultowe wartości formulaża 
		if($_GET["action"] == "edit")
		{
			if(isset($_GET["id"]))
			{
				$editQuery = "SELECT * FROM studenci WHERE \"ID\" = " . $_GET["id"];
				$editObject = $db->query($editQuery)->fetch();
			}
		}

		//wyswietlanie formulaza do dodawania lub edycji wpisów
		echo '<form action="Maciej Widziński 2c.php" method="POST">';
		echo '<table>';
		echo '<input type="hidden" name="queryType" value="' . $_GET["action"] . '">';
		if(isset($_GET["id"]))
		{
			echo '<input type="hidden" name="id" value="' . $_GET["id"] . '">';
		}
		foreach($dbKeys as $key)
		{
			echo '<tr><td><label for="' . $key . '">' . $key;
			if (in_array(str_replace(" ", "_", $key), $notNullColumns))
				echo '*';
			echo '</td><td><input type="text" name="' . $key . '" id="' . $key . '"';
			//ustawienie defaultowej wartości textboxów przy edycji 
			if(isset($editObject))
			{
				if($key == "Data Urodzenia")
					echo 'value="' . gmdate("d F Y", $editObject[$key]) . '"';
				else
					echo 'value="' . $editObject[$key] . '"';
			}
			echo '>';
		}
		echo '<tr><td><input type="submit" value="submit" style="width: 100%;"></td></tr>';
		echo '</table>';
		echo '</form>';
		echo '<br><br><br><h4 style="color: red;">* oznacza pole wymagane</h4>';
	}
}
catch(PDOException $e){
	echo 'Błąd: ' . $e->getMessage();
}
//Working at line 92 and 158, lot's of comments to delete 
?>
