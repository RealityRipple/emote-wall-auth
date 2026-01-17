<?php
 $PATH_BASE = '../../';
 $JSON_AUTH = $PATH_BASE.'data/auth.json';

 require_once($PATH_BASE.'inc/addrs.php.inc');
 require_once($PATH_BASE.'inc/redir.php.inc');
 require_once($PATH_BASE.'inc/session.php.inc');

 function getInfo($oID)
 {
  $url = addrOf('kick', 'channel');
  $hHdrs = array();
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
  if (!array_key_exists('data', $j))
   return false;
  if (count($j['data']) !== 1)
   return false;
  if (!array_key_exists('broadcaster_user_id', $j['data'][0]))
   return false;
  if (!array_key_exists('slug', $j['data'][0]))
   return false;
  return $j['data'][0];
 }

 function showRedir($toURI)
 {
  $contents = file_get_contents($PATH_BASE.'ht/k/success.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showError($state, $err)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  $contents = file_get_contents($PATH_BASE.'ht/k/error.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%ERR_DESC%', htmlentities($err['error']), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showUnknown($state, $data)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  $contents = file_get_contents($PATH_BASE.'ht/k/unknown.ht');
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
  $contents = file_get_contents($PATH_BASE.'ht/k/cancel.ht');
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

 if (array_key_exists('error', $_GET))
 {
  if ($_GET['error'] === 'access_denied')
   showCancel($state);
  if ($_GET['error'] === 'invalid_scope')
   showError($state, array('error' => 'This Emote Wall requires the "channel:read" scope to function.'));
 }

 $jAuth = json_decode(file_get_contents($JSON_AUTH), true);
 $clientID = false;
 $client_secret = false;
 $verifier = false;
 $challenge = false;
 $chMethod = false;
 if ($jAuth !== null && array_key_exists('kick', $jAuth))
 {
  if (array_key_exists('client_id', $jAuth['kick']))
   $clientID = $jAuth['kick']['client_id'];
  if (array_key_exists('client_secret', $jAuth['kick']))
   $client_secret = $jAuth['kick']['client_secret'];
  if (array_key_exists('challenge', $jAuth['kick']))
   $challenge = $jAuth['kick']['challenge'];
  if (array_key_exists('challenge_method', $jAuth['kick']))
   $chMethod = $jAuth['kick']['challenge_method'];
  if (array_key_exists('verifier', $jAuth['kick']))
   $verifier = $jAuth['kick']['verifier'];
 }

 if ($clientID === false || $client_secret === false || $challenge === false || $chMethod === false || $verifier === false)
  showError($state, array('error' => 'The Kick API is currently unavailable.'));

 if (!array_key_exists('code', $_GET) || preg_match('/[^A-Z0-9]/', $_GET['code']) === 1)
 {
  $defscope = 'channel:read events:subscribe';
  $uParams = array(
   'client_id' => $clientID,
   'redirect_uri' => addrOf('global', 'kick'),
   'response_type' => 'code',
   'scope' => $defscope,
   'state' => $state,
   'code_challenge' => $challenge,
   'code_challenge_method' => $chMethod
  );
  redirectTo(addrOf('kick', 'login').'?'.http_build_query($uParams));
 }

 $hHdrs = array();
 $hHdrs[] = 'Content-Type: application/x-www-form-urlencoded';
 $hVars = array(
  'grant_type' => 'authorization_code',
  'client_id' => $clientID,
  'client_secret' => $client_secret,
  'redirect_uri' => addrOf('global', 'kick'),
  'code' => $_GET['code'],
  'code_verifier' => $verifier
 );
 $ch = curl_init();
 curl_setopt($ch, CURLOPT_URL, addrOf('kick', 'refresh'));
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
  $buffer = json_encode(array('error' => errHTTP($code)));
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
  if (array_key_exists('error', $j))
   showError($state, $j);
  showUnknown($state, $buffer);
 }

 $access_token = $j['access_token'];
 $refresh_token = $j['refresh_token'];
 $scope = $j['scope'];
 $aScopes = explode(' ', $scope);
 if (!in_array('channel:read', $aScopes))
  showError($state, array('error' => 'This Emote Wall requires the "channel:read" scope to function.'));

 $uInfo = getInfo($access_token);
 if ($uInfo === false)
  showError($state, array('error' => 'There was an error retrieving your channel\'s information from Kick.'));

 if (!in_array('events:subscribe', $aScopes) && !array_key_exists('slug', $uInfo))
  showError($state, array('error' => 'There was an error retrieving your channel slug from Kick.'));

 $toURI.= '#service=kick';
 $toURI.= ';slug='.$uInfo['slug'];
 if (in_array('events:subscribe', $aScopes))
  $toURI.= ';oauth_refresh='.$refresh_token;

 showRedir($toURI);
?>