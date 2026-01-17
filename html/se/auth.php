<?php
 $PATH_BASE = '../../';
 $JSON_AUTH = $PATH_BASE.'data/auth.json';

 require_once($PATH_BASE.'inc/addrs.php.inc');
 require_once($PATH_BASE.'inc/err.php.inc');

 header('Access-Control-Allow-Origin: *');
 header('Access-Control-Allow-Headers: *');
 header('Referrer-Policy: no-referrer');

 function refresh($cID, $cSec, $rTok)
 {
  $url = addrOf('streamelements', 'refresh');
  $vars = array(
   'client_id' => $cID,
   'client_secret' => $cSec,
   'grant_type' => 'refresh_token',
   'refresh_token' => $rTok
  );
  $hHdrs = array();
  $hHdrs[] = 'Content-Type: application/x-www-form-urlencoded';
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
  curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
  curl_setopt($ch, CURLOPT_TIMEOUT, 45);
  curl_setopt($ch, CURLOPT_HTTPHEADER, $hHdrs);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($vars));
  $ret = array();
  $ret['data'] = curl_exec($ch);
  if ($ret['data'] === false)
   $ret['error'] = curl_error($ch);
  $ret['code'] = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  $ret['type'] = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
  unset($ch);
  return $ret;
 }

 function doRef($cID, $cSec, $rTok)
 {
  $ret = refresh($cID, $cSec, $rTok);
  if ($ret['data'] === false)
   errJSON('net', $ret['error']);

  $mime = strtolower($ret['type']);
  if (strpos($mime, ';') !== false)
   $mime = substr($mime, 0, strpos($mime, ';'));
  if ($mime !== 'application/json')
   errJSON('net', 'Not JSON');

  $j = json_decode($ret['data'], true);
  if ($j === null)
   errJSON('net', 'Not JSON');

  if (array_key_exists('error', $j))
  {
   switch ($j['error'])
   {
    case 'invalid_grant': errJSON('auth', $j);
   }
   errJSON('api', $j);
  }

  if (!array_key_exists('access_token', $j))
   errJSON('api', $j);

  return $j;
 }

 function newRef($cID, $cSec, $rTok)
 {
  $jRef = doRef($cID, $cSec, $rTok);
  if (!$jRef)
   errJSON('api', 'Unexpected Refresh Failure');
  header('Content-Type: application/json');
  exit(json_encode($jRef));
 }

 $jAuth = @json_decode(file_get_contents($JSON_AUTH), true);
 $clientID = false;
 $client_secret = false;
 if ($jAuth !== null && array_key_exists('streamelements', $jAuth))
 {
  if (array_key_exists('client_id', $jAuth['streamelements']))
   $clientID = $jAuth['streamelements']['client_id'];
  if (array_key_exists('client_secret', $jAuth['streamelements']))
   $client_secret = $jAuth['streamelements']['client_secret'];
 }
 if ($clientID === false || $client_secret === false)
  errJSON('svc', 'API Not Available');

 $rcvRefresh = false;
 if (array_key_exists('refresh', $_POST) && preg_match('/[^A-Za-z0-9-_]/', $_POST['refresh']) === 0)
  $rcvRefresh = $_POST['refresh'];
 if ($rcvRefresh === false)
  errJSON('req', 'Missing Parameter');

 newRef($clientID, $client_secret, $rcvRefresh);
?>