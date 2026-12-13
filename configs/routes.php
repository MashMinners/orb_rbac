<?php
$this->get('/', 'F16inkin\ORB\RBAC\Test\Controllers\TestController::start');
$this->get('app/cmis/keygen/generate', 'Application\Main\CMIS\Controllers\KeygenGeneratorController::generate');