<?php
header("Access-Control-Allow-Origin: *");
header('Content-Type: application/json; charset=utf-8');

error_reporting(E_ALL);
ini_set('display_errors', '1');

include_once('Controller.php');

use Api\Controller;

// $MFB_CONFIG wird in Controller.php aus config.php / config.local.php geladen
$cont = new Controller($MFB_CONFIG);


