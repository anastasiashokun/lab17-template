<?php
require_once "config_class.php";

// Клас для роботи з базою даних MySQL (через PDO)
class DataBase {

    private $config;
    private $pdo;

    public function __construct() {
        $this->config = new Config();
        $this->pdo = new PDO("mysql:host=" . $this->config->host . ";charset=utf8mb4",
            $this->config->user, $this->config->password);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // створюємо базу даних, якщо її ще немає, і обираємо її
        $this->pdo->exec("CREATE DATABASE IF NOT EXISTS `" . $this->config->db . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->pdo->exec("USE `" . $this->config->db . "`");
    }

    // Екранування значення для підстановки в SQL-запит
    private function q($value) {
        return $this->pdo->quote((string)$value);
    }

    // Універсальна вибірка з таблиці
    public function select($table_name, $fields, $where = "", $order = "", $up = true) {
        $fields = implode(", ", $fields);
        $sql = "SELECT $fields FROM `$table_name`";
        if ($where != "") $sql .= " WHERE $where";
        if ($order != "") {
            $sql .= " ORDER BY `$order`";
            $sql .= $up ? " ASC" : " DESC";
        }
        return $this->pdo->query($sql)->fetchAll();
    }

    // Додавання запису
    public function insert($table_name, $new_values) {
        $keys = "`" . implode("`, `", array_keys($new_values)) . "`";
        $vals = implode(", ", array_map(array($this, "q"), array_values($new_values)));
        $this->pdo->exec("INSERT INTO `$table_name` ($keys) VALUES ($vals)");
        return true;
    }

    // Оновлення запису за ID
    public function updateOnID($table_name, $id, $upd_fields) {
        if (!$this->existsID($table_name, $id)) return false;
        $set = array();
        foreach ($upd_fields as $key => $value) $set[] = "`$key` = " . $this->q($value);
        $this->pdo->exec("UPDATE `$table_name` SET " . implode(", ", $set) . " WHERE `id` = " . $this->q($id));
        return true;
    }

    // Видалення за умовою
    public function delete($table_name, $where = "") {
        $sql = "DELETE FROM `$table_name`";
        if ($where != "") $sql .= " WHERE $where";
        $this->pdo->exec($sql);
        return true;
    }

    public function deleteAll($table_name) {
        return $this->delete($table_name);
    }

    // Видалення запису за ID
    public function deleteOnID($table_name, $id) {
        if (!$this->existsID($table_name, $id)) return false;
        return $this->delete($table_name, "`id` = " . $this->q($id));
    }

    // Отримати значення поля за іншим полем
    public function getField($table_name, $field_out, $field_in, $value_in) {
        $data = $this->select($table_name, array($field_out), "`$field_in` = " . $this->q($value_in));
        if (count($data) != 1) return false;
        return $data[0][$field_out];
    }

    public function getFieldOnID($table_name, $id, $field) {
        if (!$this->existsID($table_name, $id)) return false;
        return $this->getField($table_name, $field, "id", $id);
    }

    public function setFieldOnID($table_name, $id, $field, $value) {
        return $this->updateOnID($table_name, $id, array($field => $value));
    }

    // Запис цілком за ID
    public function getElementOnID($table_name, $id) {
        if (!$this->existsID($table_name, $id)) return false;
        $data = $this->select($table_name, array("*"), "`id` = " . $this->q($id));
        return $data[0];
    }

    // створюємо функцію, за допомогою якої можна отримати всі записи із таблиці
    public function getAll($table_name, $order, $up) {
        return $this->select($table_name, array("*"), "", $order, $up);
    }

    public function getAllOnField($table_name, $field, $value, $order, $up) {
        return $this->select($table_name, array("*"), "`$field` = " . $this->q($value), $order, $up);
    }

    public function getRandomElements($table_name, $count) {
        $count = (int)$count;
        return $this->pdo->query("SELECT * FROM `$table_name` ORDER BY RAND() LIMIT $count")->fetchAll();
    }

    public function getLastID($table_name) {
        $data = $this->select($table_name, array("MAX(`id`) AS max_id"));
        return $data[0]["max_id"];
    }

    public function getCount($table_name) {
        $data = $this->select($table_name, array("COUNT(*) AS cnt"));
        return (int)$data[0]["cnt"];
    }

    public function isExists($table_name, $field, $value) {
        $data = $this->select($table_name, array("id"), "`$field` = " . $this->q($value));
        return count($data) > 0;
    }

    // Перевірка існування ID
    public function existsID($table_name, $id) {
        if (!preg_match("/^[1-9][0-9]*$/", (string)$id)) return false;
        return $this->isExists($table_name, "id", $id);
    }

    // Створення таблиць і початкових даних (для демонстрації)
    public function install() {
        $opt = "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS sections (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255), meta_desc VARCHAR(255), meta_key VARCHAR(255)) $opt");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS articles (id INT AUTO_INCREMENT PRIMARY KEY, section_id INT, title VARCHAR(255), full_text TEXT, `date` INT) $opt");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS banners (id INT AUTO_INCREMENT PRIMARY KEY, code TEXT) $opt");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS menu (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255), link VARCHAR(255)) $opt");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, login VARCHAR(100), password VARCHAR(32), regdate INT) $opt");
        if ($this->getCount("menu") == 0) {
            $this->insert("menu", array("title" => "Головна", "link" => "index.php"));
            $this->insert("menu", array("title" => "PHP", "link" => "index.php?section=1"));
            $this->insert("menu", array("title" => "MVC", "link" => "index.php?section=2"));
            $this->insert("sections", array("title" => "PHP", "meta_desc" => "Статті про PHP", "meta_key" => "php"));
            $this->insert("sections", array("title" => "MVC", "meta_desc" => "Статті про MVC", "meta_key" => "mvc"));
            $this->insert("articles", array("section_id" => 1, "title" => "Шаблонізатор у PHP", "full_text" => "Шаблонізатор підставляє дані в готові шаблони.", "date" => time()));
            $this->insert("articles", array("section_id" => 2, "title" => "Що таке MVC", "full_text" => "Model, View, Controller.", "date" => time()));
            $this->insert("banners", array("code" => "<div class='banner'>Банер: вивчай PHP!</div>"));
        }
    }
}
?>
