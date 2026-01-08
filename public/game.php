<?php
session_start();
//detekce new game, aby se nezobrazovalo rozpočet se neodeslal
$isNewSession = false;
if (!isset($_SESSION['initialized'])) {
    $isNewSession = true;
    $_SESSION['initialized'] = true;
} else {
    $isNewSession = false;
}
//reset hry
if (isset($_POST['destroy'])) {
  session_destroy();
  header('Location: ' . $_SERVER['PHP_SELF']);
  exit;
}

// aby nemělo php kecy že tyhle klíče neexistujou
if (!isset($_SESSION['wheat'])) $_SESSION['wheat'] = 20;
if (!isset($_SESSION['wood'])) $_SESSION['wood'] = 10;
if (!isset($_SESSION['stone'])) $_SESSION['stone'] = 10;
//LIDI
$population = isset($_SESSION['population']) ? $_SESSION['population'] : 3;

$farmers;
$wooders;
$stoners;

$oznameni = [];

//VALIDACE FORMULÁŘE
$valid = true;
  $farmers = (int)($_POST['wheat']??0);
  $wooders = (int)($_POST['wood']??0);
  $stoners = (int)($_POST['stone']??0);
  $growth = isset($_POST['popgrowth']) ? $_POST['popgrowth'] : "nobreed";
  
  if ($farmers + $wooders + $stoners > $population) {
    $valid = false;
    $oznameni[] = "Bylo přiřazeno více obyvatel než je ve vesnici!";
  }
  // Kontrola baráků
  $housesToBuild = (int)($_POST['houses'] ?? 0);
  if ($housesToBuild > 0) {
    $woodNeeded = $housesToBuild * 15;
    $stoneNeeded = $housesToBuild * 10;
    $woodAvailable = $_SESSION['wood'] ?? 0;
    $stoneAvailable = $_SESSION['stone'] ?? 0;
    
    if ($woodAvailable < $woodNeeded || $stoneAvailable < $stoneNeeded) {
      $valid = false;
      $oznameni[] = "Nemáš dostatek zdrojů na stavbu {$housesToBuild} domů!";
    }
  }
//odchyt refreshe namísto submitu
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
  $valid = false;
}
if (!$valid && !$isNewSession) {//TODO kontrola default values aby se to nezobrazovalo napoprvý
  $oznameni[] = "<b>Rozpočet se neodeslal, přepracuj ho.</b>";
}

$wheat = $_SESSION['wheat'];
$wood = $_SESSION['wood'];
$stone = $_SESSION['stone'];

$houses = isset($_SESSION['houses'])? $_SESSION['houses']:1; //1 dům - 5 lidí


if ($valid) {
  $wheat += $farmers*5;
  $wood += $wooders*5;
  $stone += $stoners*5;

  //ať lidi mají co jíst
  $umirajici = calculateDeaths($wheat, $population);
  if ($umirajici>0) {
    $oznameni[] = "Kvůli nedostatku jídla letos nepřežilo {$umirajici} lidí.";
    $population -= $umirajici;
    if ($population<=0) {
      $oznameni[] = "Vymřelo celé město! Můžeš vládnout tak leda vrabcům.";
    }
  }
  
  $wheat-= $population*3;

  //dělání dětí
  if ($growth == "breed" && $wheat > 5) {
    $freePlaces = $houses * 5 - $population;
    if ($freePlaces > 1) {
        $maxSpace = $freePlaces - 1;
        $maxPeople = intdiv($population, 3);//celočíselné dělení, aby se 3 lidem nenarodilo pět dětí
        $newBabies = min($maxSpace, $maxPeople);
        if ($newBabies > 0) {
            $population += $newBabies;
            $oznameni[] = "V městě se narodilo {$newBabies} nových dětí!";
        }
    }
}

  //stavění baráků
  if ((int)$_POST['houses'] > 0) {
    $housesToBuild = (int)$_POST['houses'];
  $wood -= $housesToBuild * 15;
  $stone -= $housesToBuild * 10;
  $houses += $housesToBuild;
  $oznameni[] = "Postavil jsi {$housesToBuild} domů!";
  }

  if ($houses *5 < $population) {
    $dying = $population - ($houses *5);
    $population -= $dying;
    $oznameni[] = "Zemřelo {$dying} obyvatel, protože nemělo, kde bydlet!";
  }

  //EVENTY
  if($population>5) {//aby to hráče nehitlo hned první kolo
    $random = rand(1, 20);
    if ($random == 1) {
      $oznameni[] = "V městě se rozrostla morová epidemie! Zemřela polovina obyvatelstva.";
      $population = floor($population/2);
    }elseif ($random == 2 && $houses>3) {
      $oznameni[] = "Dva domy letos padly v plamenech! Jejich obyvatelé příští zimu nepřežijou!";
      $houses -=2;
    }elseif ($random == 3 && $random == 4 && $houses*5>$population) {
      $oznameni[] = "Do města se přistěhoval jeden tulák!";
      $population++;
    }elseif ((4<$random&&$random<9 ) && $farmers>0) {
      $oznameni[] = "Úroda byla letos extra štědrá! Každý farmář udělal více pšenice!";
      $wheat += $farmers*2;
    }elseif ($random==10 || $random == 9) {
      $oznameni[] = "Jedna z našich spižíren pšenice chytla plamenem!";
      $wheat -= floor($wheat/3);
    }elseif ($random == 11 && $population>10 && $houses*5>$population+5) {
      $oznameni[] = "Do města se přistěhovala skupina tuláků!";
      $population += 5;
    }
    elseif ($random == 19 && $wheat>40) {
      $oznameni[] = "Jeden občan zapálil část naší zásoby pšenice! Zaplatil za to životem.";
      $population--;
      $wheat-=10;
    }elseif ($random == 20 && $wooders>0) {
      $oznameni[] = "Snůška dřeva byla letos více než obvykle!";
      $wood+=$wooders*2;
    }
  }

  //check jestli je zboží v limitech
  if ($wheat > 100) {
    $wheat = 100;
    $oznameni[] = "Sklady pšenice jsou přeplněny!";
  }if ($stone > 50) {
    $stone = 50;
    $oznameni[] = "Sklady kamene jsou přeplněny!";
  }if ($wood > 50) {
    $wood = 50;
    $oznameni[] = "Dřevníky jsou přeplněny!";
  }
}

function calculateDeaths($wheat, $population) {
  $peopleWhoCanEat = floor($wheat / 3);
  $returning =  max(0, $population - $peopleWhoCanEat);
  if ($returning>0) {
    $oznameni[] = "Kvůli nedostatku jídla letos nepřežilo {$returning} lidí.";
  }
  return $returning;
}
$_SESSION['wheat'] = $wheat;
$_SESSION['wood'] = $wood;
$_SESSION['stone'] = $stone;
$_SESSION['population'] = $population;
$_SESSION['houses'] = $houses;

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title>Hamurabi</title>
  <style>
    .container {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
    }
    .section {
      flex: 1;
      min-width: 250px;
    }
  </style>
</head>

<body>
  <h1>Hamurabi</h1>
  <div class="container">
    <div class="section">
      <h2>Zdroje</h2>
      <h3>Dřevo</h3>
      <p><?= $wood ?>/50</p>
      <h3>Kámen</h3>
      <p><?= $stone ?>/50</p>
      <h3>Pšenice</h3>
      <p><?= $wheat ?>/100 | populace spotřebuje: <?= $population*3?></p>
      <h3>Město</h3>
      <p>Obyvatelé: <?=$population?> | Kapacita města: <?=$houses*5?></p>
      <p>Domy: <?=$houses?> </p>
    </div>
    <div class="section">
      <h2>Oznámení</h2>
      <?php foreach ($oznameni as $oznameni_text): ?>
        <p><?= $oznameni_text ?></p>
      <?php endforeach; ?>
      <?php if ($population<=0): ?>
        <form action="game.php" method="post"> 
          <input type="submit" name="destroy" value="restartovat hru">
        </form>
      <?php endif; ?>
    </div>
    <div class="section">
      <h2>Plán na další rok</h2>
      <form action="game.php" method="post">
        Počet farmářů (+5 pšenice): <input type="number" name="wheat" value="<?=$farmers?>"><br>
        Počet dřevorubců (+5 dřeva): <input type="number" name="wood" value="<?=$wooders?>"><br>
        Počet horníků (+5 kamene): <input type="number" name="stone" value="<?=$stoners?>"><br>
        <p>Podpořit vzrůst populace<input type="radio" value="breed" name="popgrowth"> | Zatrhnout vzrůstu populace <input type="radio" value="nobreed" name="popgrowth" checked></p>
        Postavit nový dům (cena: 15 dřeva, 10 kamene): <input type="number" name="houses"><br>
        <input type="submit" value="Odevzdat rozpočet na rok">
      </form>
      <form action="game.php" method="post"> 
        <input type="submit" name="destroy" value="zničit session">
      </form>
    </div>
  </div>
</body>
</html>