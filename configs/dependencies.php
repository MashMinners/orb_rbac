<?php
use F16inkin\ORB\Engine\Database\IConnector;
use F16inkin\ORB\Engine\Router\IRouter;

return [
    #Factories
    'Application' => \DI\factory('\F16inkin\ORB\Engine\Core\ApplicationFactory::create'),
    IRouter::class => DI\factory('\F16inkin\ORB\Engine\Core\RouterFactory::create'),
    #Dependencies
    IConnector::class => DI\get('\F16inkin\ORB\Engine\Database\MySQLDbConnector'),
    'Emitter' => DI\get(\Laminas\HttpHandlerRunner\Emitter\SapiStreamEmitter::class),
    //Подключение конфигуратора для системы авторизации (папка, файл, усилен)
    //\Engine\Auth\Config\Configurator::class => DI\create()->constructor('/../configs', 'auth', true)
];
