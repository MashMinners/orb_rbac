<?php
# 1. Корень проекта — всегда на уровень выше public
const PROJECT_ROOT = __DIR__;
chdir(PROJECT_ROOT);

# Автозагрузка
require PROJECT_ROOT . '/vendor/autoload.php';

# 2. DI контейнер
$container = \F16inkin\ORB\Engine\Core\ContainerFactory::create();

# 3. Приложение
$app = $container->get('Application');

# 4. Запрос
$request = \Laminas\Diactoros\ServerRequestFactory::fromGlobals();

# 5. Запуск
$app->run($request);