<?php

use Symfony\Component\HttpFoundation\Request;

require_once __DIR__ ."/../../../../vendor/autoload.php";
require_once __DIR__ . '/../service/AllocationService.php';

$request = Request::createFromGlobals();
$service = new AllocationService();

$addPerson = $service->addPersonToAllocations($request);

if($addPerson['spStatus'] == 1){
    $response['success'] = true;
}else{
    $response['success'] = false;
    $response['errMsg'] = $addPerson['errorMessage'];
}

echo json_encode($response);


