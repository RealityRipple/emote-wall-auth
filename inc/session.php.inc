<?php
 function UUIDv4()
 {
  return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
   random_int(0, 0xffff), random_int(0, 0xffff),
   random_int(0, 0xffff),
   random_int(0, 0x0fff) | 0x4000,
   random_int(0, 0x3fff) | 0x8000,
   random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff)
  );
 }

 function redirSessionSave($id, $val)
 {
  if (session_status() !== PHP_SESSION_ACTIVE)
  {
   $tSN = session_name();
   if ($tSN !== false && array_key_exists($tSN, $_COOKIE))
   {
    $tSV = $_COOKIE[$tSN];
    if (!preg_match('/^[a-zA-Z0-9,\-]{22,40}$/', $tSV))
     return false;
   }
   $goodSess = @session_start();
   if ($goodSess === false)
   {
    session_regenerate_id(true);
    session_start();
   }
  }
  $_SESSION[$id] = $val;
  return true;
 }

 function redirSessionRead($uuid)
 {
  if (session_status() !== PHP_SESSION_ACTIVE)
  {
   $tSN = session_name();
   if ($tSN !== false && array_key_exists($tSN, $_COOKIE))
   {
    $tSV = $_COOKIE[$tSN];
    if (!preg_match('/^[a-zA-Z0-9,\-]{22,40}$/', $tSV))
     return false;
   }
   $goodSess = @session_start();
   if (!$goodSess)
   {
    session_regenerate_id(true);
    session_start();
   }
  }
  if (array_key_exists($uuid, $_SESSION))
   return urldecode($_SESSION[$uuid]);
  return false;
 }

?>