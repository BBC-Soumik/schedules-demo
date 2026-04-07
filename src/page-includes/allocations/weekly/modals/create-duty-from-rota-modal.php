<?php
use Symfony\Component\HttpFoundation\Request;

require_once __DIR__ ."/../../../../vendor/autoload.php";
require_once __DIR__ . '/../service/AllocationRepository.php';
$repository = new AllocationRepository();
$request = Request::createFromGlobals();

$result = $repository->createDutyFromRota($request->get('allocationId'), $request->get('schedulingTeamId'));

echo json_encode($result[0]);

