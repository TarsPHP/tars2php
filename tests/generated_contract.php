<?php
require __DIR__.'/client/PHPTest/PHPServer/obj/TestTafServiceServant.php';
require __DIR__.'/server/PHPTest/PHPServer/obj/TestTafServiceServant.php';

$client = new ReflectionClass(ClientServer\servant\PHPTest\PHPServer\obj\TestTafServiceServant::class);
$server = new ReflectionClass(Server\servant\PHPTest\PHPServer\obj\TestTafServiceServant::class);
if (!$server->isInterface() || !$server->hasMethod('sayHelloWorld')) {
    throw new RuntimeException('Missing generated interface');
}
foreach ($server->getMethods() as $method) {
    $params = $client->getMethod($method->name)->getParameters();
    if (count($params) !== $method->getNumberOfParameters()) throw new RuntimeException($method->name);
    foreach ($method->getParameters() as $index => $parameter) {
        if ($params[$index]->name !== $parameter->name ||
            $params[$index]->isPassedByReference() !== $parameter->isPassedByReference()) {
            throw new RuntimeException("Contract mismatch in $method->name at $index");
        }
    }
}
if (!$client->getMethod('sayHelloWorld')->getParameters()[1]->isPassedByReference()) {
    throw new RuntimeException('Missing output parameter');
}
