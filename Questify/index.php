<?php require_once __DIR__.'/includes/functions.php'; if(!empty($_SESSION['user_id'])) go($_SESSION['role'].'/dashboard.php'); go('login.php');
