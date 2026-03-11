<?php
 $PATH_BASE = '../../';
 $JSON_AUTH = $PATH_BASE.'data/auth.json';

 require_once($PATH_BASE.'inc/addrs.php.inc');

 header('Access-Control-Allow-Origin: *');
 header('Access-Control-Allow-Headers: *');
 header('Referrer-Policy: no-referrer');

 if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS')
  exit();
 $cliHdrs = apache_request_headers();

 function readXFWD($v, &$fwds, &$xfwds)
 {
  $fwdLst = explode(',', $v);
  for ($i = 0; $i < count($fwdLst); $i++)
  {
   $fwdN = trim($fwdLst[$i]);
   $isV6 = strpos($fwdN, '.') === false;
   if ($isV6)
   {
    if (substr($fwdN, 0, 1) === '[')
    {
     $fwdN = substr($fwdN, 1);
     if (strpos($fwdN, ']:') !== false)
      $fwdN = substr($fwdN, 0, strpos($fwdN, ']:'));
     else if (substr($fwdN, -1) === ']')
      $fwdN = substr($fwdN, 0, -1);
     else
      continue;
    }
   }
   else
   {
    if (strpos($fwdN, ':') !== false)
     $fwdN = substr($fwdN, 0, strrpos($fwdN, ':'));
   }
   $xfwds[] = $fwdN;
   if ($isV6)
    $fwdN = '"[' + $fwdN + ']"';
   $fwds[] = 'for='.$fwdN;
  }
 }

 function readFWD($v, &$fwds, &$xfwds)
 {
  $fwdLst = explode(',', $v);
  for ($i = 0; $i < count($fwdLst); $i++)
  {
   $fwdD = trim($fwdLst[$i]);
   $fwdG = explode(';', $fwdD);
   $lnG = array();
   for ($j = 0; $j < count($fwdG); $j++)
   {
    list($fwdK, $fwdV) = explode('=', $fwdG[$j], 2);
    switch ($fwdK)
    {
     case 'for':
      $isV6 = strpos($fwdV, '.') === false;
      $xfwds[] = trim($fwdV, ' \n\r\t\v\x00[]');
      if ($isV6)
       $fwdV = '"['.$fwdV.']"';
     case 'by':
     case 'host':
     case 'proto':
      $lnG[$fwdK] = $fwdV;
      break;
    }
   }
   $fwdN = '';
   if (array_key_exists('for', $lnG))
    $fwdN = 'for='.$lnG['for'];
   else
    $fwdN = 'for=unknown';
   if (array_key_exists('by', $lnG))
    $fwdN .= ';by='.$lnG['by'];
   if (array_key_exists('host', $lnG))
    $fwdN .= ';host='.$lnG['host'];
   if (array_key_exists('proto', $lnG))
    $fwdN .= ';proto='.$lnG['proto'];
   $fwds[] = $fwdN;
  }
 }

 function fail($status, $error, $message = '')
 {
  http_response_code($status);
  header('Content-Type: application/json');
  exit(json_encode(array('error' => $error, 'status' => $status, 'message' => $message)));
 }

 function updateInfo($path)
 {
  $jAuth = @json_decode(file_get_contents($path), true);
  if ($jAuth === null)
   return $jAuth;
  if (!array_key_exists('twitch', $jAuth))
   return $jAuth;
  if (array_key_exists('expires', $jAuth['twitch']) && $jAuth['twitch']['expires'] - (30 * 60) > time())
   return $jAuth;
  $post = array(
   'client_id' => $jAuth['twitch']['client_id'],
   'client_secret' => $jAuth['twitch']['client_secret'],
   'grant_type' => 'client_credentials'
  );
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, 'https://id.twitch.tv/oauth2/token');
  curl_setopt($ch, CURLOPT_POST, 1);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER ,1);
  curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
  $result = curl_exec($ch);
  $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  if ($status_code !== 200)
  {
   $jAuth['twitch']['access_token'] = false;
   $jAuth['twitch']['expires'] = 0;
   file_put_contents($path, json_encode($jAuth, JSON_PRETTY_PRINT | JSON_FORCE_OBJECT));
   return $jAuth;
  }
  $jRet = json_decode($result, true);
  if (!array_key_exists('access_token', $jRet))
   return;
  $jAuth['twitch']['access_token'] = $jRet['access_token'];
  $jAuth['twitch']['expires'] = (time() + $jRet['expires_in']);
  file_put_contents($path, json_encode($jAuth, JSON_PRETTY_PRINT | JSON_FORCE_OBJECT));
  return $jAuth;
 }

 $jAuth = updateInfo($JSON_AUTH);

 $myCliID = false;
 $myToken = false;
 if ($jAuth !== null && array_key_exists('twitch', $jAuth))
 {
  if (array_key_exists('client_id', $jAuth['twitch']))
   $myCliID = $jAuth['twitch']['client_id'];
  if (array_key_exists('access_token', $jAuth['twitch']))
   $myToken = $jAuth['twitch']['access_token'];
 }
 if ($myCliID === false)
  fail(500, 'API Unavailable', 'Proxy Offline');
 if ($myToken === false)
  fail(500, 'API Unavailable', 'Proxy Offline');

 $knownRedirs = array(
  'users' => array('id|login' => array(400, 'Bad Request', 'The id or login query parameter is required unless the request uses a user access token.')),
  'bits/cheermotes' => array(),
  'channels' => array('broadcaster_id' => array(400, 'Bad Request', 'Missing required parameter "broadcaster_id"')),
  'teams' => array('id' => array(400, 'Bad Request', 'The id query parameter is required.')),
  'teams/channel' => array('broadcaster_id' => array(400, 'Bad Request', 'Missing required parameter "broadcaster_id"')),
  'chat/emotes' => array('broadcaster_id' => array('code' => 400, 'Bad Request', 'Missing required parameter "broadcaster_id"')),
  'chat/emotes/global' => array()
 );

 if (!array_key_exists('p', $_GET))
  fail(404, 'Not Found');
 $redirTo = $_GET['p'];
 if (!array_key_exists($redirTo, $knownRedirs))
  fail(404, 'Not Found');
 foreach ($knownRedirs[$redirTo] as $query => $fail)
 {
  if (!str_contains($query, '|'))
  {
   if (!array_key_exists($query, $_GET))
    fail(...array_values($fail));
   continue;
  }
  $aQ = explode('|', $query);
  $found = false;
  for ($i = 0; $i < count($aQ); $i++)
  {
   if (array_key_exists($aQ[$i], $_GET))
   {
    $found = true;
    break;
   }
  }
  if (!$found)
   fail(...array_values($fail));
 }

 $hHdrs = array();
 $hHdrs[] = 'Accept: */*';
 if ($_SERVER['REQUEST_METHOD'] === 'POST')
  $hHdrs[] = 'Content-Type: application/json';
 $hHdrs[] = 'Authorization: Bearer '.$jAPI['access_token'];
 $hHdrs[] = 'Client-Id: '.$jAPI['client_id'];
 $fwds = array();
 $xfwds = array();
 $inVias = array();
 foreach ($cliHdrs as $k => $v)
 {
  switch (strtolower($k))
  {
   case 'via':
    $inVias[] = $v;
    break;
   case 'user-agent':
   case 'dnt':
   case 'priority':
   case 'sec-ch-ua':
   case 'sec-ch-ua-mobile':
   case 'sec-ch-ua-platform':
   case 'accept-language':
    $hHdrs[] = $k.': '.$v;
    break;
   case 'x-forwarded-for':
    readXFWD($v, $fwds, $xfwds);
    break;
   case 'forwarded':
    readFWD($v, $fwds, $xfwds);
    break;
  }
 }

 $newH = $_SERVER['REMOTE_ADDR'];
 $extH = getHostByName(addrOf('global', 'host'));
 $intH = $_SERVER['SERVER_ADDR'];

 $xfwds[] = $newH;
 $xfwds[] = $extH;

 $isV6 = strpos($newH, '.') === false;
 if ($isV6)
  $newH = '"['.$newH.']"';

 $fwds[] = 'for='.$newH.';by='.$extH.';proto='.$_SERVER['REQUEST_SCHEME'];
 if ($extH !== $intH)
  $fwds[] = 'for='.$extH.';by='.$intH.';proto='.$_SERVER['REQUEST_SCHEME'];

 $outVia = $_SERVER['SERVER_PROTOCOL'];
 if (substr($outVia, 0, 5) === 'HTTP/')
  $outVia = substr($outVia, 5);
 $outVia.= ' '.$extH;

 $outVia2 = false;
 if ($extH !== $intH)
 {
  $outVia2 = $_SERVER['SERVER_PROTOCOL'];
  if (substr($outVia2, 0, 5) === 'HTTP/')
   $outVia2 = substr($outVia2, 5);
  $outVia2.= ' '.$intH;
 }

 $outVias = '';
 if (count($inVias) > 0)
  $outVias = implode(', ', $inVias).', ';
 $outVias.= $outVia;

 if (!!$outVia2)
  $outVias.= ', '.$outVia2;

 $hHdrs[] = 'X-Forwarded-For: '.implode(', ', $xfwds);
 $hHdrs[] = 'X-Forwarded-Proto: '.$_SERVER['REQUEST_SCHEME'];
 $hHdrs[] = 'Forwards: '.implode(', ', $fwds);
 $hHdrs[] = 'Via: '.$outVias;

 $u = addrOf('twitch', 'helix').$redirTo;
 $g = array();
 foreach ($_GET as $k => $v)
 {
  if ($k === 'p')
   continue;
  $g[$k] = $v;
 }
 $u.= '?'.http_build_query($g);
 $ch = curl_init($u);
 $headers = array();
 curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
 curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 6);
 curl_setopt($ch, CURLOPT_TIMEOUT, 6);
 curl_setopt($ch, CURLOPT_HTTPHEADER, $hHdrs);
 if ($_SERVER['REQUEST_METHOD'] === 'POST')
 {
  curl_setopt($ch, CURLOPT_POST, true);
  $send = file_get_contents('php://input');
  curl_setopt($ch, CURLOPT_POSTFIELDS, $send);
 }
 curl_setopt($ch, CURLOPT_HEADERFUNCTION,
  function($curl, $header) use (&$headers)
  {
   $len = strlen($header);
   $header = explode(':', $header, 2);
   if (count($header) < 2)
    return $len;
   $headers[strtolower(trim($header[0]))][] = trim($header[1]);
   return $len;
  }
 );
 $result = curl_exec($ch);
 $retCode = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
 $retMIME = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
 $retIP = curl_getinfo($ch, CURLINFO_PRIMARY_IP);

 http_response_code($retCode);
 header('Content-Type: '.$retMIME);

 $retVias = false;
 foreach ($headers as $k => $v)
 {
  if (substr($k, 0, 15) === 'access-control-')
   continue;
  switch ($k)
  {
   case 'content-type':
   case 'server':
    break;
   case 'via':
    $retVias = $v;
    break;
   default:
    for ($i = 0; $i < count($v); $i++)
    {
     header($k.': '.$v[$i]);
    }
    break;
  }
 }

 $retVia = '';
 if ($retVias !== false)
  $retVia = implode(', ', $retVias).', ';

 $rV = curl_getinfo($ch, CURLINFO_HTTP_VERSION);
 $sV = '1.0';
 switch ($rV)
 {
  case CURL_HTTP_VERSION_1_0:
   $sV = '1.0';
   break;
  case CURL_HTTP_VERSION_1_1:
   $sV = '1.1';
   break;
  case CURL_HTTP_VERSION_2_0:
  case CURL_HTTP_VERSION_2TLS:
  case CURL_HTTP_VERSION_2_PRIOR_KNOWLEDGE:
   $sV = '2.0';
   break;
 }

 $retVia.= $sV.' '.$retIP.', ';
 $retVia.= '2.0 '.$intH;
 if ($extH !== $intH)
  $retVia.= ', 2.0 '.$extH;

 header('Via: '.$retVia);

 if ($result === false)
 {
  $result = curl_error($ch);
  exit($result);
 }
 exit($result);
?>