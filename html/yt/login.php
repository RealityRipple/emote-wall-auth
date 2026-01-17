<?php
 $PATH_BASE = '../../';
 $JSON_AUTH = $PATH_BASE.'data/auth.json';

 require_once($PATH_BASE.'inc/addrs.php.inc');
 require_once($PATH_BASE.'inc/redir.php.inc');
 require_once($PATH_BASE.'inc/session.php.inc');

 function showRedir($toURI)
 {
  $contents = file_get_contents($PATH_BASE.'ht/yt/success.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showError($state, $err)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  $contents = file_get_contents($PATH_BASE.'ht/yt/error.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%ERR_TYPE%', htmlentities($err['error']), $contents);
  $contents = str_replace('%ERR_DESC%', htmlentities($err['error_description']), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showUnknown($state, $data)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  $contents = file_get_contents($PATH_BASE.'ht/yt/unknown.ht');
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
  $contents = file_get_contents($PATH_BASE.'ht/yt/cancel.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%URI%', $toURI, $contents);
  exit($contents);
 }

 function showNoRefresh($state, $clientID, $scope, $looped)
 {
  $toURI = redirSessionRead($state);
  if (!$toURI)
   redirectTo(addrOf('global', 'home'));
  if ($looped)
  {
   $contents = file_get_contents($PATH_BASE.'ht/yt/no-refresh-loop.ht');
   $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
   $contents = str_replace('%URI%', $toURI, $contents);
   exit($contents);
  }
  $uParams = array(
   'client_id' => $clientID,
   'redirect_uri' => addrOf('global', 'youtube'),
   'response_type' => 'code',
   'access_type' => 'offline',
   'scope' => $scope,
   'state' => $state.'_loop',
   'prompt' => 'consent select_account',
   'include_granted_scopes' => 'false'
  );
  $fromURI = addrOf('youtube', 'login').'?'.http_build_query($uParams);
  $contents = file_get_contents($PATH_BASE.'ht/yt/no-refresh.ht');
  $contents = str_replace('%HOST%', addrOf('global', 'home'), $contents);
  $contents = str_replace('%FROM_URI%', $fromURI, $contents);
  $contents = str_replace('%TO_URI%', $toURI, $contents);
  exit($contents);
 }

 function clearOldToken($tok)
 {
  $url = addrOf('youtube', 'revoke').'?'.http_build_query(array('token' => $tok));
  $vars = '';
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
  curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
  curl_setopt($ch, CURLOPT_TIMEOUT, 45);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, $vars);
  $buffer = curl_exec($ch);
  $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  if ($httpcode === 200)
   return true;
  return false;
 }

 function _doRetry()
 {
  $contents = <<<PAGE
<html lang="en">
 <head>
  <title>YouTube Authentication</title>
  <style>
   body
   {
    margin: 1em 2em;
    font-size: 150%;
   }
  </style>
 </head>
 <body>
  <p>Cleaning up old Tokens...</p>
  <p>Choose your profile again, please!</p>
  <script>window.setTimeout(function(){window.history.go(-1);}, 1500);</script>
 </body>
</html>
PAGE;
  exit($contents);
 }

 $state = false;
 if (array_key_exists('state', $_GET) && preg_match('/^[A-F0-9]{8}-[A-F0-9]{4}-4[A-F0-9]{3}-[A-F0-9]{4}-[A-F0-9]{12}$/', $_GET['state']) === 1)
  $state = $_GET['state'];
 if (!$state)
  redirectTo(addrOf('global', 'home'));

 $looped = false;
 if (substr($state, -5) === '_loop')
 {
  $state = substr($state, 0, -5);
  $looped = true;
 }

 $toURI = redirSessionRead($state);
 if (!$toURI)
  redirectTo(addrOf('global', 'home'));

 if (array_key_exists('error', $_GET) && $_GET['error'] === 'access_denied')
  showCancel($state);

 $jAuth = json_decode(file_get_contents($JSON_AUTH), true);
 $clientID = false;
 $client_secret = false;
 if ($jAuth !== null && array_key_exists('youtube', $jAuth))
 {
  if (array_key_exists('client_id', $jAuth['youtube']))
   $clientID = $jAuth['youtube']['client_id'];
  if (array_key_exists('client_secret', $jAuth['youtube']))
   $client_secret = $jAuth['youtube']['client_secret'];
 }

 if ($clientID === false || $client_secret === false)
  showError($state, array('error' => 'service', 'error_description' => 'The YouTube API is currently unavailable.'));

 if (!array_key_exists('code', $_GET) || preg_match('/[^A-Za-z0-9-_\/]/', $_GET['code']) === 1)
 {
  $defscope = 'https://www.googleapis.com/auth/youtube.readonly https://www.googleapis.com/auth/youtube.channel-memberships.creator';
  $uParams = array(
   'client_id' => $clientID,
   'redirect_uri' => addrOf('global', 'youtube'),
   'response_type' => 'code',
   'access_type' => 'offline',
   'scope' => $defscope,
   'state' => $state,
   'prompt' => 'consent select_account',
   'include_granted_scopes' => 'false'
  );
  redirectTo(addrOf('youtube', 'login').'?'.http_build_query($uParams));
 }

 $hVars = array(
  'grant_type' => 'authorization_code',
  'client_id' => $clientID,
  'client_secret' => $client_secret,
  'redirect_uri' => addrOf('global', 'youtube'),
  'code' => $_GET['code']
 );
 $ch = curl_init();
 curl_setopt($ch, CURLOPT_URL, addrOf('youtube', 'refresh'));
 curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
 curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
 curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
 curl_setopt($ch, CURLOPT_TIMEOUT, 45);
 curl_setopt($ch, CURLOPT_POST, true);
 curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($hVars));
 $buffer = curl_exec($ch);
 if ($buffer === false)
  $buffer = curl_error($ch);
 if ($buffer === '')
 {
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $buffer = json_encode(array('error' => 'request', 'error_description' => errHTTP($code)));
 }
 unset($ch);

 $j = json_decode($buffer, true);
 if ($j === null)
  showUnknown($state, $buffer);


 if (!array_key_exists('access_token', $j))
 {
  if (array_key_exists('error', $j) && array_key_exists('error_description', $j))
   showError($state, $j);
  showUnknown($state, $buffer);
 }

 $access_token = $j['access_token'];

 if (!array_key_exists('refresh_token', $j))
 {
  if (array_key_exists('scope', $j))
   $scope = $j['scope'];
  else
   $scope = false;
  $oldTok = clearOldToken($access_token);
  if (!$oldTok)
   showNoRefresh($state, $clientID, $scope, $looped);
  _doRetry();
 }

 $refresh_token = $j['refresh_token'];

 if (array_key_exists('scope', $j))
 {
  $scope = $j['scope'];
  $aScopes = explode(' ', $scope);
  if (!in_array('https://www.googleapis.com/auth/youtube.readonly', $aScopes))
   showError($state, array('error' => 'unusable_scope', 'error_description' => 'This Emote Wall requires the &quot;youtube.readonly&quot; scope to function.'));
 }

 $toURI.= '#service=youtube';
 $toURI.= ';client='.$clientID;
 $toURI.= ';oauth='.$access_token;
 $toURI.= ';oauth_refresh='.$refresh_token;
 showRedir($toURI);
?>