<?php
 $PATH_BASE = '../';
 $JSON_AUTH = $PATH_BASE.'data/auth.json';

 $scOK = array();

 $scOK['twitch'] = array();
 $scOK['twitch'][] = 'chat:read';
 $scOK['twitch'][] = 'moderator:read:followers';
 $scOK['twitch'][] = 'moderator:read:shoutouts';
 $scOK['twitch'][] = 'channel:read:redemptions';
 $scOK['twitch'][] = 'channel:read:hype_train';
 $scOK['twitch'][] = 'channel:read:polls';
 $scOK['twitch'][] = 'channel:read:predictions';
 $scOK['twitch'][] = 'channel:read:goals';
 $scOK['twitch'][] = 'channel:read:charity';

 $scOK['youtube'] = array();
 $scOK['youtube'][] = 'https://www.googleapis.com/auth/youtube.readonly';
 $scOK['youtube'][] = 'https://www.googleapis.com/auth/youtube.channel-memberships.creator';

 $scOK['kick'] = array();
 $scOK['kick'][] = 'channel:read';
 $scOK['kick'][] = 'events:subscribe';

 $scOK['trovo'] = array();
 $scOK['trovo'][] = 'chat_connect';

 require_once($PATH_BASE.'inc/addrs.php.inc');
 require_once($PATH_BASE.'inc/err.php.inc');
 require_once($PATH_BASE.'inc/redir.php.inc');
 require_once($PATH_BASE.'inc/session.php.inc');

 $jAuth = json_decode(file_get_contents($JSON_AUTH), true);
 if (!$jAuth)
  errHTML('svc', 'API Unavailable');

 $svc = 'twitch';
 if (array_key_exists('v', $_POST))
 {
  switch ($_POST['v'])
  {
   case 'twitch':
   case 'youtube':
   case 'kick':
   case 'trovo':
    $svc = $_POST['v'];
    break;
  }
 }
 if (!array_key_exists($svc, $jAuth))
  errHTML('svc', 'API Unavailable');

 if (!array_key_exists('c', $_POST))
  errHTML('req', 'Missing Client ID');
 if (!array_key_exists('client_id', $jAuth[$svc]))
  errHTML('svc', 'API Unavailable');
 if ($jAuth[$svc]['client_id'] !== $_POST['c'])
  errHTML('req', 'Unsupported Client ID');
 $client = $_POST['c'];

 if (!array_key_exists('r', $_POST))
  errHTML('req', 'Missing Redirect Address');
 $destAddr = addrOf('global', $svc);
 if (!$destAddr)
  errHTML('svc', 'API Unavailable');
 if ($destAddr !== $_POST['r'])
  errHTML('req', 'Unsupported Redirect Address');
 $redir = $_POST['r'];

 if (!array_key_exists('s', $_POST))
  errHTML('req', 'Missing Scope');
 $scope = $_POST['s'];
 $scList = explode(' ', $scope);
 for ($i = 0; $i < count($scList); $i++)
 {
  if (!in_array($scList[$i], $scOK[$svc]))
   errHTML('req', 'Unsupported Scope');
 }

 if (!array_key_exists('u', $_POST))
  errHTML('req', 'Missing URI');
 $uri = filter_var($_POST['u'], FILTER_VALIDATE_URL);
 if (!$uri)
  errHTML('req', 'Invalid URI');

 $rtype = 'code';
 if (array_key_exists('t', $_POST))
 {
  switch ($_POST['t'])
  {
   case 'code':
   case 'token':
    $rtype = $_POST['t'];
    break;
  }
 }

 $id = UUIDv4();
 $url = false;
 $sName = false;
 $uParams = array(
  'client_id' => $client,
  'redirect_uri' => $redir,
  'response_type' => $rtype,
  'scope' => $scope,
  'state' => $id
 );

 switch ($svc)
 {
  case 'youtube':
   $sName = 'YouTube';
   $url = addrOf('youtube', 'login');
   $uParams['access_type'] = 'offline';
   $uParams['prompt'] = 'select_account';
   break;
  case 'kick':
   $sName = 'Kick';
   $url = addrOf('kick', 'login');
   if (!array_key_exists('kick', $jAuth))
    errHTML('svc', 'Kick API Unavailable');
   if (!array_key_exists('challenge', $jAuth['kick']) || !array_key_exists('challenge_method', $jAuth['kick']))
    errHTML('svc', 'Kick API Unavailable');
   $uParams['code_challenge'] = $jAuth['kick']['challenge'];
   $uParams['code_challenge_method'] = $jAuth['kick']['challenge_method'];
   break;
  case 'trovo':
   $sName = 'Trovo';
   $url = addrOf('trovo', 'login');
   break;
  default:
   $sName = 'Twitch';
   $url = addrOf('twitch', 'login');
   $uParams['force_verify'] = 'true';
   break;
 }

 $url.= '?'.http_build_query($uParams);

 if (!redirSessionSave($id, $uri))
  errHTML('svc', 'Invalid Session');
 redirectTo($url);
?>