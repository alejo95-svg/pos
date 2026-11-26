<?php

$host = "localhost";
$dbname = "tolitamal";
$user = "root";
$password = "";

try{
    $conn = new mysqli($host, $user, $password, $dbname);
}
catch(Exception $e){
    die('Error: ' . $e->GetMessage());
}











