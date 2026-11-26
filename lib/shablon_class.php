<?php
// здійснюємо підключення створених раніше класів
require_once "config_class.php";
require_once "article_class.php";
require_once "section_class.php";
require_once "user_class.php";
require_once "menu_class.php";
require_once "banner_class.php";
require_once "message_class.php";

abstract class Modules { // створюємо абстрактний клас Modules з основними функціями для роботи з боками сайту
    // створюємо поля з ідентифікаторами класів, кожен з яких буде доступним в батьківських класах, що відповідатимуть за обробку своєї окремої ключової сторінки
    protected $config;
    protected $article;
    protected $section;
    protected $user;
    protected $menu;
    protected $banner;
    protected $message;
    protected $data;

    public function __construct($db) { // створюємо конструктор, в який передаємо усі об'єкти бази даних
        session_start();
        $this->config = new Config();
        $this->article = new Article($db);
        $this->section = new Section($db);
        $this->user = new User($db);
        $this->menu = new Menu($db);
        $this->banner = new Banner($db);
        $this->message = new Message();
        $this->data = $this->secureData($_GET);
    }

    public function getContent() { // створюємо функцію, яка передає значення елементів шаблону сайту main.tpl
        $sr["title"] = $this->getTitle();
        $sr["meta_desc"] = $this->getDescription();
        $sr["meta_key"] = $this->getKeyWords();
        $sr["menu"] = $this->getMenu();
        $sr["auth_user"] = $this->getAuthUser();
        $sr["banners"] = $this->getBanners();
        $sr["top"] = $this->getTop();
        $sr["middle"] = $this->getMiddle();
        $sr["bottom"] = $this->getBottom();
        return $this->getReplaceTemplate($sr, "main");
    }

    // створюємо функції для даних, які присутні в кожному класі, що відповідатимуть за формування контенту цих сторінок
    abstract protected function getTitle();
    abstract protected function getDescription();
    abstract protected function getKeyWords();
    abstract protected function getMiddle();

    protected function getMenu() { // створюємо функцію, що формує всі пункти меню та здійснює з'єднання їх за допомогою шаблону menu_item.tpl
        $menu = $this->menu->getAll();
        $text = "";
        for ($i = 0; $i < count($menu); $i++) {
            $sr["title"] = $menu[$i]["title"];
            $sr["link"] = $menu[$i]["link"];
            $text .= $this->getReplaceTemplate($sr, "menu_item");
        }
        return $text;
    }

    protected function getAuthUser() { // створюємо функцію, що формує форму входу на сайт
        $sr["message_auth"] = "";
        return $this->getReplaceTemplate($sr, "form_auth");
    }

    protected function getBanners() { // створюємо функцію, що здійснює обробку шаблону із банерами
        $banners = $this->banner->getAll();
        $text = "";
        for ($i = 0; $i < count($banners); $i++) {
            $sr["code"] = $banners[$i]["code"];
            $text .= $this->getReplaceTemplate($sr, "banner");
        }
        return $text;
    }

    // створюємо функції getTop та getBottom для контенту, який присутній на окремих сторінках сайту
    protected function getTop() {
        return "";
    }

    protected function getBottom() {
        return "";
    }

    private function secureData($data) { // створюємо функцію, яка здійснює перевірку даних на коректність введення і їх повернення у вигляді $data
        foreach ($data as $key => $value) {
            if (is_array($value)) $data[$key] = $this->secureData($value); // перевіряємо чи не є дані, що надходять масивом
            else $data[$key] = htmlspecialchars($value);
        }
        return $data;
    }

    protected function getTemplate($name) { // створюємо функцію, в яку передаємо назву шаблону обробки адресної сторінки
        $text = file_get_contents($this->config->dir_temp . $name . ".tpl");
        return str_replace("%address%", $this->config->address, $text);
    }

    protected function getReplaceTemplate($sr, $template) { // створюємо функцію, яка дозволяє перетворити всі tpl-файли та подати їх у вигляді масиву даних
        return $this->getReplaceContent($sr, $this->getTemplate($template));
    }

    private function getReplaceContent($sr, $content) {
        $search = array();
        $replace = array();
        $i = 0;
        foreach ($sr as $key => $value) {
            $search[$i] = "%$key%";
            $replace[$i] = $value;
            $i++;
        }
        return str_replace($search, $replace, $content);
    }
}
?>
