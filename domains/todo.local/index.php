<?php
class Task{
    public $id;
    public $title;
    public $done = false;
    public $priority = "normal"; #Задача 1
    public $created = ""; #Задача 4

    public function __construct($id, $title, $priority = "normal") {
        $this->id    = $id;
        $this->title = $title;
        $this->priority = $priority; #Задача 1
    }

    public function toggle() {
        $this->done = !$this->done;
    }

    public function toArray() {
        return [
            "id"    => $this->id,
            "title" => $this->title,
            "done"  => $this->done,
            "priority"=>$this->priority, #Задача 1
            "created"=>$this->created, #Задача 4
        ];
    }

    public static function fromArray($a) {
        $task = new Task($a["id"], $a["title"]);
        $task->done = $a["done"];
        $task->priority = $a["priority"] ?? "normal"; #Задача 1
        $task->created = $a["created"] ??"";
        return $task;
    }
}

class Tasklist {
    private $tasks = [];
    private $file = "tasks.json";

    public function add(Task $t) {
        $this->tasks[] = $t;
    }

    public function all() {
        return $this->tasks;
    }

    public function nextId() {
        $max = 0;
        foreach ($this->tasks as $t) {
            if ($t->id > $max) $max = $t->id;
        }
        return $max + 1;
    }

    public function find($id) {
        foreach ($this->tasks as $t) {
            if ($t->id === $id) return $t;
        }
        return null;
    }

    public function remove($id) {
        $this->tasks = array_values(array_filter(
            $this->tasks,
            fn($t) => $t->id !== $id
        ));
    }

    public function save() {
        $data = [];
        foreach ($this->tasks as $t) {
            $data[] = $t->toArray();
        }
        file_put_contents(
            $this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $this->tasks[] = Task::fromArray($a);
        }
    }

    public function countDone(){
        $n=0;
        foreach($this->tasks as $t) {
            if ($t->done) $n++;
        }
        return $n; #Задача 2
    }

    public function filter($mode){
        $arr = $this->tasks;
        if($mode==="active"){
            $arr = array_filter($arr, fn($t) => $t->done);
        }elseif($mode=== "done"){
            $arr = array_filter($arr, fn($t) => $t->done);
        }
        $rank=fn($t) => $t->done ? 2 : ($t->priority==="important" ? 0 : 1);
        usort($arr, fn($a, $b)=>[$rank($a), $a->id] <=> [$rank($b), $b->id]); #Задача 4
        return ($arr); #Задача 3
    }
}

$list = new TaskList();
$list->load();

// 1. Добавление задачи (форма отправлена методом POST)
if (isset($_POST["title"]) && trim($_POST["title"]) !== "") {
    $newTask = new Task($list->nextId(), trim($_POST["title"]));
    $newTask->priority = (isset($_POST["priority"]) && $_POST["priority"] === "important") #Задача 1
        ? "important" : "normal";
    $newTask->created=date("d.m.Y H:i"); #Задача 4
    $list->add($newTask);
    $list->save();
    header("Location: index.php");   // перезагрузка, чтобы форма не отправилась повторно
    exit;
}

// 2. Переключение статуса (ссылка ?toggle=ID)
if (isset($_GET["toggle"])) {
    $task = $list->find((int)$_GET["toggle"]);
    if ($task) {
        $task->toggle();
        $list->save();
    }
    header("Location: index.php");
    exit;
}

// 3. Удаление (ссылка ?delete=ID)
if (isset($_GET["delete"])) {
    $list->remove((int)$_GET["delete"]);
    $list->save();
    header("Location: index.php");
    exit;
}

$mode = $_GET["filter"] ?? "all"; #Задача 3
$tasks = $list->filter($mode); #Задача 3
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Мой список задач</title>
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 30px auto; }
        .done { text-decoration: line-through; color: gray; }
        li { margin: 6px 0; }
        a { color: #047857; text-decoration: none; margin-left: 8px; }
    </style>
</head>
<body>
    <h1>Мой список задач</h1>
    <?php
    $total=count($list->all());
    $done=$list->countDone();
    ?>
    <p>Всего задач: <?= $total ?>, выполнено: <?= $done ?>, осталось: <?= $total - $done ?></p> <!-- Задача 2 -->
    <form method="post">
    <input type="text" name="title" placeholder="Новая задача..." required>
    <select name="priority"> <!-- Задача 1 -->
        <option value="normal">Обычный</option>
        <option value="important">Важный</option>
    </select>
    <button type="submit">Добавить</button>
  </form>

  <ul>
    <p>
        <a href="?filter=all">Все</a>
        <a href="?filter=active">Активные</a>
        <a href="?filter=done">Выполненные</a>
    </p> <!-- Задача 3 -->
  <?php foreach ($tasks as $t): ?>
    <li class="<?= $t->done ? "done" : "" ?>">
        <?php if ($t->priority=== "important"): ?> 🔥 <?php endif; ?>  <!-- Задача 1 -->
      <?= htmlspecialchars($t->title) ?>
      <?php if ($t->created !== ""): ?>
        <div style="color: grey; font-size:12px;"><?= $t->created ?></div>
      <?php endif ?>  <!-- Задача 4 -->
      <a href="?toggle=<?= $t->id ?>">✓</a>
      <a href="?delete=<?= $t->id ?>">✖</a>
    </li>
  <?php endforeach; ?>
  </ul>

  <?php if (count($list->all()) === 0): ?>
    <p>Пока задач нет. Добавьте первую!</p>
  <?php endif; ?>
</body>
</html>