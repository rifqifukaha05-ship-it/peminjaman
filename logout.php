<?php
require 'config.php';
$_SESSION = [];
session_destroy();
header('Location: ' . BASE . 'login.php');
