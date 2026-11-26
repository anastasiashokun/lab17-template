<?php
// Головна сторінка сайту: використовує шаблонізатор із lib/shablon_class.php
require_once "lib/shablon_class.php";

class FrontPageContent extends Modules {

    protected function getTitle() {
        return "Головна сторінка";
    }

    protected function getDescription() {
        return "Тестовий сайт на власному шаблонізаторі";
    }

    protected function getKeyWords() {
        return "php, шаблонізатор";
    }

    protected function getMiddle() {
        $text = "<h2>Статті</h2>";
        $articles = $this->article->getAllSortDate();
        foreach ($articles as $a) {
            $text .= "<h3>" . htmlspecialchars($a["title"]) . "</h3>";
            $text .= "<p>" . htmlspecialchars($a["full_text"]) . "</p>";
            $text .= "<small>" . date("d.m.Y", $a["date"]) . "</small>";
        }
        return $text;
    }
}

$db = new DataBase();
$db->install(); // створює таблиці й тестові дані, якщо їх ще немає

$page = new FrontPageContent($db);
echo $page->getContent();
?>
