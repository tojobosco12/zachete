<?php 
session_start();
session_destroy();
//$_SESSION= array();

// if(ini_get("session.usee_cookies")){
//     $params=session_get_cookie_params;
//     setcookie(session_name(), '', time()-42000,
//     $params["path"],$params["domain"],
//     $params["secure"],$params["httponly"]);
// }
header("location: login.php");
exit();
?>