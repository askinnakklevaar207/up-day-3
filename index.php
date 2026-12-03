<?php
interface Renderable{
    public function render();
}
abstract class MediaItem {
    public $title;
    public $year;

    public $isBorrowed = false; #Задание 2

    public function __construct($title, $year) {
        $this->title = $title;
        $this->year = (int)$year;
    }
    // каждый потомок обязан назвать свой тип ("Книга", "Журнал"...)
    abstract public function getType();

    // общая логика поиска: ищем подстроку в названии (без учёта регистра)
    public function matches($query) {
        return $query === "" 
            || mb_stripos($this->title, $query) !== false; 
    }

    // возраст издания — общий метод для всех потомков
    public function getAge(){
        return (int)date("Y")-$this->year;
    }

    public function toggleBorrowed(){
        $this->isBorrowed = !$this->isBorrowed;
    } #Задание 2
}

class Book extends MediaItem implements Renderable {
    public $author;

    public function __construct($title, $year, $author) {
        parent::__construct($title, $year);
        $this->author = $author;
    }

    public function getType() { return "Книга"; }

    public function matches($query) {
        return parent::matches($query)
            || mb_stripos($this->author, $query) !== false;
    }

    public function render(){
        $t = htmlspecialchars($this->title);
        $a = htmlspecialchars($this->author);
        return "<div class='card-item'><b>📕 $t</b><br>"
             . "{$this->getType()} • $a • {$this->year} г. <br>"
             . "<small>Возраст издания: {$this->getAge()} лет</small></div>";
    }
}

class Magazine extends MediaItem implements Renderable {
    public $number;

    public function __construct($title, $year, $number) {
        parent::__construct($title, $year);
        $this->number = $number;
    }

    public function getType() { return "Журнал"; }

    public function render(){
        $t = htmlspecialchars($this->title);
        return "<div class='card-item'><b>📰 $t</b><br>"
            . "{$this->getType()} • №{$this->number} • {$this->year} г.</div>";
    }
}

class Library {
    private $items = [];
    private $file = "library.json";

    public function add(MediaItem $item) {
        $this->items[] = $item;
    }

    // поиск: возвращает только подходящие издания
    public function search($query, $sort = "" ) {
        $result = [];
        foreach ($this->items as $i=>$item) {
            if ($item->matches(trim($query))) $result[$i] = $item; #Задание 2
        }
        if ($sort==="year"){
            uasort($result, fn($a, $b) => $a->year <=> $b->year);
        } #Задание 3
        return $result;
    }

    public function count() {
        return count($this->items);
    }

    public function save() {
        $data = [];
        foreach ($this->items as $item) {
            $row[] = $this->itemToArray($item);
            $row["borrowed"]=$item->isBorrowed; #Задание 2
            $data[] = $row;
        }
        file_put_contents($this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $item = null;
            if ($a["type"] === "book"){
                $item=new Book($a["title"], $a["year"], $a["author"]);
            }elseif ($a["type"] === "magazine"){
                $item=new Magazine($a["title"], $a["year"], $a["number"]);
            }elseif ($a["type"] === "dvd"){
                $item=new Dvd($a["title"], $a["year"], $a["duration"]); #Задание 1
            }
            if ($item){
                $item->isBorrowed = $a["borrowed"] ?? false;
                $this->items[] = $item;
            } #Задание 2
        }
    }

    private function itemToArray(MediaItem $item) {
        if ($item instanceof Book) {
            return ["type" => "book", "title" => $item->title,
                    "year" => $item->year, "author" => $item->author];
        }
        if ($item instanceof Dvd){
            return ["type"=> "dvd","title"=> $item->title,
                "year"=> $item->year, "duration"=>$item->duration];
        } #Задание 1
        return ["type" => "magazine", "title" => $item->title,
                "year" => $item->year, "number" => $item->number];
    }

    public function getByIndex($i){
        return $this->items[$i] ?? null;
    } #Задание 2

    public function stats(){
        $s = ["books"=>0, "magazines"=>0, "dvds"=>0];
        foreach ($this->items as $item) {
            if ($item instanceof Book) $s["books"]++;
            elseif ($item instanceof Magazine) $s["magazines"]++;
            elseif ($item instanceof Dvd) $s["dvds"]++;
        }
        return $s;
    } #Задание 3
}

class Dvd extends MediaItem implements Renderable {
    public $duration;

    public function __construct($title, $year, $duration) {
        parent::__construct($title, $year);
        $this->duration = $duration;
    }

    public function getType() {return "DVD";}

    public function render() {
        $t = htmlspecialchars($this->title);
        return "<div class='card-item'><b>🎬 $t</b><br>"
            ."{$this->getType()} • {$this->duration} мин • {$this->year} г.</div>";
    }
} #Задание 1

$lib = new Library();
$lib->load();

// добавление издания
if (isset($_POST["title"], $_POST["year"], $_POST["kind"])) {
    $title = trim($_POST["title"]);
    $year  = (int)$_POST["year"];

    if ($title !== "" && $year > 1400 && $year <= (int)date("Y")) {
        if ($_POST["kind"] === "book") {
            $lib->add(new Book($title, $year, trim($_POST["author"] ?? "")));
        } else {
            $lib->add(new Magazine($title, $year, (int)($_POST["number"] ?? 0)));
        }
        $lib->save();
        header("Location: index.php");
        exit;
    }
}

if ($_POST["kind"]==="book"){
    $lib->add(new Book($title, $year, trim($_POST["author"] ??"")));
}elseif($POST["kind"]==="magazine"){
    $lib->add(new Magazine($title, $year, (int)($_POST["number"] ?? 0)));
}elseif($POST["kind"]=== "dvd"){
    $lib->add(new Dvd($title, $year, (int)($_POST["duration"] ?? 0)));
} #Задание 1

if (isset($_GET["borrowed"])){
    $item=$lib->getByIndex((int)$_GET["borrowed"]);
    if ($item){
        $item->toggleBorrowed();
        $lib->save();
    }
    header("Location: index.php");
    exit;
} #Задание 2

// поисковый запрос (может быть пустым — тогда показываем всё)
$query   = $_GET["q"] ?? "";
$sort = $_GET["sort"] ??""; #Задание 3
$found   = $lib->search($query);
$st = $lib->stats(); #Задание 3
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8"><title>Библиотека</title>
  <style>
    body { font-family: sans-serif; max-width: 700px; margin: 30px auto; }
    .card-item { border: 1px solid #ccc; border-radius: 8px;
                 padding: 10px 14px; margin: 8px 0; }
    form { margin: 14px 0; padding: 12px; background: #eef2fb; border-radius: 8px; }
    .borrowed .card-item { background: #ddd; color: #666; } 
  </style> <!-- Задание 2 -->
</head>
<body>
  <h1>Электронная библиотека</h1>

  <form method="get">
    <input type="text" name="q" placeholder="Поиск по названию или автору..."
           value="<?= htmlspecialchars($query) ?>">
    <button>Найти</button>
  </form>

  <form method="post">
    <b>Добавить издание:</b><br>
    <select name="kind">
      <option value="book">Книга</option>
      <option value="magazine">Журнал</option>
      <option value="dvd">DVD</option> <!-- Задание 1 -->
    </select>
    <input type="text" name="title" placeholder="Название" required>
    <input type="number" name="year" placeholder="Год" required>
    <input type="text" name="author" placeholder="Автор (для книги)">
    <input type="number" name="number" placeholder="Номер (для журнала)">
    <input type="number" name="duration" placeholder="Длительность, мин (для DVD)"> <!-- Задание 1 -->
    <button>Добавить</button>
  </form>

  <p>Найдено изданий: <b><?= count($found) ?></b>
     (всего в библиотеке: <?= $lib->count() ?>)</p>
    <p>Книг: <?= $st["books"] ?>, журналов: <?= $st["magazines"] ?>, DVD: <?= $st["dvds"] ?></p>
    <p><a href="?sort=year&q=<?= urlencode($query) ?>">Сортировать по году</a></p> <!-- Задание 3 -->

  <?php foreach ($found as $item): ?>
    <div class="<?= $item->isBorrowed ? 'borrowed' : '' ?>">
        <?= $item->render() ?>
        <?php if ($item->isBorrowed): ?><small>на руках</small><?php endif; ?>
        <a href="?borrow=<?= $i ?>"><?= $item->isBorrowed ? "Вернуть" : "Выдать" ?></a>
    </div> <!-- Задание 2 -->
  <?php endforeach; ?>
</body></html>