<?php
#1. Автозагрузка классов
define('PROJECT_ROOT', is_dir(__DIR__ . '/../configs') ? dirname(__DIR__) : __DIR__);
chdir(PROJECT_ROOT);
require 'vendor/autoload.php';
#2. Инициализация DI контейнера
//$container = \Engine\Core\ContainerFactory::create();
$container = \F16inkin\ORB\Engine\Core\ContainerFactory::create();
#3. Создание приложения
$app = $container->get('Application');
#4. Создание запроса
$request = \Laminas\Diactoros\ServerRequestFactory::fromGlobals();
#5. Запуск
$app->run($request);