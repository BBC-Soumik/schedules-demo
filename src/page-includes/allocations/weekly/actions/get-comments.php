<?php
use Symfony\Component\HttpFoundation\Request;

require_once __DIR__ ."/../../../../vendor/autoload.php";
require_once __DIR__ . '/../service/AllocationService.php';

$request = Request::createFromGlobals();
$service = new AllocationService();

$data = $service->getAllocationComments($request);

$returnData['status'] = true;
$returnData['data'] = $data;
echo json_encode($returnData);