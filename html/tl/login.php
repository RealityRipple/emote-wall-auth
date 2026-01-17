<?php
 $PATH_BASE = '../../';
 $JSON_AUTH = $PATH_BASE.'data/auth.json';

 require_once($PATH_BASE.'inc/addrs.php.inc');
 require_once($PATH_BASE.'inc/redir.php.inc');
 require_once($PATH_BASE.'inc/session.php.inc');

 function getInfo($cID, $oID)
 {
  $url = addrOf('trovo', 'validate');
  $hHdrs = array();
  $hHdrs[] = 'Client-ID: '.$cID;
  $hHdrs[] = 'Authorization: OAuth '.$oID;
  $hHdrs[] = 'Accept: application/json';
  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 6);
  curl_setopt($ch, CURLOPT_TIMEOUT, 6);
  curl_setopt($ch, CURLOPT_HTTPHEADER, $hHdrs);
  $result = curl_exec($ch);
  if ($result === false)
   return false;
  $j = json_decode($result, true);
  if (array_key_exists('nick_name', $j))
   return $j['nick_name'];
  return false;
 }

 function showRedir($toURI)
 {
  $contents = file_get_contents($PATH_BASE.'ht/tl/success.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showError($state, $err)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  $contents = file_get_contents($PATH_BASE.'ht/tl/error.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%ERR_TYPE%', htmlentities($err['error']), $contents);
  $contents = str_replace('%ERR_DESC%', htmlentities($err['message']), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showUnknown($state, $data)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  $contents = file_get_contents($PATH_BASE.'ht/tl/unknown.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%DATA%', htmlentities($data), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showCancel($state)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  $contents = file_get_contents($PATH_BASE.'ht/tl/cancel.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 $state = false;
 if (array_key_exists('state', $_GET) && preg_match('/^[A-F0-9]{8}-[A-F0-9]{4}-4[A-F0-9]{3}-[A-F0-9]{4}-[A-F0-9]{12}$/', $_GET['state']) === 1)
  $state = $_GET['state'];
 if (!$state)
  redirectTo(addrOf('global', 'home'));
 $toURI = redirSessionRead($state);
 if (!$toURI)
  redirectTo(addrOf('global', 'home'));

 if (array_key_exists('error', $_GET) && $_GET['error'] === 'access_denied')
  showCancel($state);

 $jAuth = json_decode(file_get_contents($JSON_AUTH), true);
 $clientID = false;
 $client_secret = false;
 if ($jAuth !== null && array_key_exists('trovo', $jAuth))
 {
  if (array_key_exists('client_id', $jAuth['trovo']))
   $clientID = $jAuth['trovo']['client_id'];
  if (array_key_exists('client_secret', $jAuth['trovo']))
   $client_secret = $jAuth['trovo']['client_secret'];
 }

 if ($clientID === false || $client_secret === false)
  showError($state, array('error' => 'service', 'message' => 'The Trovo API is currently unavailable.'));

 if (!array_key_exists('code', $_GET) || preg_match('/[^a-f0-9]/', $_GET['code']) === 1)
 {
  $defscope = 'chat_connect';
  $uParams = array(
   'client_id' => $clientID,
   'redirect_uri' => addrOf('global', 'trovo'),
   'response_type' => 'code',
   'scope' => $defscope,
   'state' => $state
  );
  redirectTo(addrOf('trovo', 'login').'?'.http_build_query($uParams));
 }

 $hHdrs = array();
 $hHdrs[] = 'Accept: application/json';
 $hHdrs[] = 'Client-ID: '.urlencode($clientID);
 $hHdrs[] = 'Content-Type: application/json';
 $hVars = array(
  'grant_type' => 'authorization_code',
  'client_secret' => $client_secret,
  'redirect_uri' => addrOf('global', 'trovo'),
  'code' => $_GET['code']
 );
 $ch = curl_init();
 curl_setopt($ch, CURLOPT_URL, addrOf('trovo', 'refresh'));
 curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
 curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
 curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
 curl_setopt($ch, CURLOPT_TIMEOUT, 45);
 curl_setopt($ch, CURLOPT_HTTPHEADER, $hHdrs);
 curl_setopt($ch, CURLOPT_POST, true);
 curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($hVars));
 $buffer = curl_exec($ch);
 if ($buffer === false)
  $buffer = curl_error($ch);
 if ($buffer === '')
 {
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $buffer = json_encode(array('error' => 'request', 'message' => errHTTP($code)));
 }
 unset($ch);

 $j = json_decode($buffer, true);
 if ($j === null)
  showUnknown($state, $buffer);

 if (!array_key_exists('access_token', $j) ||
     !array_key_exists('token_type', $j) ||
     !array_key_exists('refresh_token', $j))
 {
  if (array_key_exists('error', $j) && array_key_exists('message', $j))
   showError($state, $j);
  showUnknown($state, $buffer);
 }

 $access_token = $j['access_token'];
 $refresh_token = $j['refresh_token'];

 $uInfo = getInfo($clientID, $access_token);
 if ($uInfo === false)
  showError($state, array('error' => 'validation', 'message' => 'There was an error retrieving your channel\'s information from Trovo.'));

 $toURI.= '#service=trovo';
 $toURI.= ';channel='.$uInfo;
 $toURI.= ';client='.$clientID;
 $toURI.= ';oauth='.$access_token;
 $toURI.= ';oauth_refresh='.$refresh_token;
 showRedir($toURI);
?>