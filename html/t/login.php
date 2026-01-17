<?php
 $PATH_BASE = '../../';
 $JSON_AUTH = $PATH_BASE.'data/auth.json';

 require_once($PATH_BASE.'inc/addrs.php.inc');
 require_once($PATH_BASE.'inc/redir.php.inc');
 require_once($PATH_BASE.'inc/session.php.inc');

 function getInfo($cID, $oID)
 {
  $url = addrOf('twitch', 'validate');
  $hHdrs = array();
  $hHdrs[] = 'Client-Id: '.$cID;
  $hHdrs[] = 'Authorization: Bearer '.$oID;
  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 6);
  curl_setopt($ch, CURLOPT_TIMEOUT, 6);
  curl_setopt($ch, CURLOPT_HTTPHEADER, $hHdrs);
  $result = curl_exec($ch);
  if ($result === false)
   return false;
  $j = json_decode($result, true);
  if (array_key_exists('login', $j))
   return $j['login'];
  return false;
 }

 function showRedir($toURI)
 {
  $contents = file_get_contents($PATH_BASE.'ht/t/success.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showError($state, $err)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  $contents = file_get_contents($PATH_BASE.'ht/t/error.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%ERR_TYPE%', htmlentities($err['status']), $contents);
  $contents = str_replace('%ERR_DESC%', htmlentities($err['message']), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showUnknown($state, $data)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  $contents = file_get_contents($PATH_BASE.'ht/t/unknown.ht');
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
  $contents = file_get_contents($PATH_BASE.'ht/t/cancel.ht');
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
 if ($jAuth !== null && array_key_exists('twitch', $jAuth))
 {
  if (array_key_exists('client_id', $jAuth['twitch']))
   $clientID = $jAuth['twitch']['client_id'];
  if (array_key_exists('client_secret', $jAuth['twitch']))
   $client_secret = $jAuth['twitch']['client_secret'];
 }

 if ($clientID === false || $client_secret === false)
  showError($state, array('status' => 'service', 'message' => 'The Twitch API is currently unavailable.'));

 if (!array_key_exists('code', $_GET) || preg_match('/[^A-Za-z0-9]/', $_GET['code']) === 1)
  redirectTo(addrOf('global', 'return'));

 $hHdrs = array();
 $hHdrs[] = 'Content-Type: application/x-www-form-urlencoded';
 $hVars = array(
  'grant_type' => 'authorization_code',
  'client_id' => $clientID,
  'client_secret' => $client_secret,
  'redirect_uri' => addrOf('global', 'twitch'),
  'code' => $_GET['code']
 );
 $ch = curl_init();
 curl_setopt($ch, CURLOPT_URL, addrOf('twitch', 'refresh'));
 curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
 curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
 curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
 curl_setopt($ch, CURLOPT_TIMEOUT, 45);
 curl_setopt($ch, CURLOPT_HTTPHEADER, $hHdrs);
 curl_setopt($ch, CURLOPT_POST, true);
 curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($hVars));
 $buffer = curl_exec($ch);
 if ($buffer === false)
  $buffer = curl_error($ch);
 if ($buffer === '')
 {
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $buffer = json_encode(array('status' => 'request', 'message' => errHTTP($code)));
 }
 unset($ch);

 $j = json_decode($buffer, true);
 if ($j === null)
  showUnknown($state, $buffer);

 if (!array_key_exists('access_token', $j) ||
     !array_key_exists('scope', $j) ||
     !array_key_exists('token_type', $j) ||
     !array_key_exists('refresh_token', $j))
 {
  if (array_key_exists('status', $j) && array_key_exists('message', $j))
   showError($state, $j);
  showUnknown($state, $buffer);
 }

 $access_token = $j['access_token'];
 $refresh_token = $j['refresh_token'];
 for ($i = 0; $i < count($j['scope']); $i++)
 {
  if (strpos($j['scope'][$i], ':read:') !== -1)
   continue;
  if (substr($j['scope'][$i], -5) === ':read')
   continue;
  showError($state, array('status' => 'unusable_scope', 'message' => 'The Emote wall only supports read-only scopes.'));
 }

 $uInfo = getInfo($clientID, $access_token);
 if ($uInfo === false)
  showError($state, array('status' => 'validation', 'message' => 'There was an error retrieving your channel\'s information from Twitch.'));

 $toURI.= '#service=twitch';
 $toURI.= ';channel='.$uInfo;
 $toURI.= ';client='.$clientID;
 $toURI.= ';oauth='.$access_token;
 $toURI.= ';oauth_refresh='.$refresh_token;
 showRedir($toURI);
?>