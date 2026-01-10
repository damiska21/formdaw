<?php
$file = __DIR__ . '/scoreboard.json';
$scores = [];

if (file_exists($file)) {
  $json = file_get_contents($file);
  $data = json_decode($json, true);
  if (is_array($data)) {
    $scores = $data;
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title>Hamurabi - Žebříček</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body {
      font-family: 'Courier New', monospace;
      background-color: #000;
      color: #00ff00;
      padding: 20px;
      line-height: 1.6;
    }
    h1, h2 {
      color: #ffff00;
      margin-bottom: 15px;
    }
    a {
      color: #00ffff;
      text-decoration: none;
    }
    a:hover {
      color: #ffffff;
      text-decoration: underline;
    }
    table {
      border-collapse: collapse;
      width: 100%;
      max-width: 800px;
      margin-top: 20px;
      border: 2px solid #00ff00;
    }
    th {
      background-color: #003300;
      color: #ffff00;
      padding: 10px;
      text-align: center;
      border: 1px solid #00ff00;
    }
    td {
      padding: 8px 12px;
      text-align: center;
      border: 1px solid #00ff00;
    }
    tr:nth-child(even) {
      background-color: #001100;
    }
    p {
      margin-bottom: 10px;
    }
  </style>
</head>

<body>
  <h1>Hamurabi</h1>
  <p>Hamurabi je jednoduchá hra o hospodaření vesničky. Zkus získat maximální skóre!</p>
  <p>Momentálně se hra ukládá do žebříčku až když zemřeš, což je možná nemožné s dobrou taktikou :D</p>
  <p><a href="game.php">Spustit hru</a></p>

  <h2>Žebříček</h2>
  <?php if (empty($scores)): ?>
    <p>Ještě tu nejsou žádná skóre. Zahraj si první hru!</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Přezdívka</th>
          <th>Maximální populace</th>
          <th>Přežitých zim</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($scores as $entry): ?>
          <tr>
            <td><?= htmlspecialchars($entry['username'] ?? '') ?></td>
            <td><?= htmlspecialchars((string)($entry['peakpopulation'] ?? '')) ?></td>
            <td><?= htmlspecialchars((string)($entry['years'] ?? '')) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</body>

</html>