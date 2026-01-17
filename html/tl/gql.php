<?php
 $PATH_BASE = '../../';
 $JSON_AUTH = $PATH_BASE.'data/auth.json';
 $AUTH_HEADER = 'REDIRECT_HTTP_AUTHORIZATION';

 require_once($PATH_BASE.'inc/addrs.php.inc');

 header('Access-Control-Allow-Origin: *');
 header('Access-Control-Allow-Headers: Authorization, Client-ID');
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

 function getInfo($cID, $oID)
 {
  $url = addrOf('trovo', 'validate');
  $hHdrs = array();
  $hHdrs[] = 'Client-ID: '.$cID;
  $hHdrs[] = 'Authorization: '.$oID;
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
  if (!array_key_exists('nick_name', $j))
   return false;
  return $j;
 }

 $jAuth = @json_decode(file_get_contents($JSON_AUTH), true);

 $myCliID = false;
 if ($jAuth !== null && array_key_exists('trovo', $jAuth))
 {
  if (array_key_exists('client_id', $jAuth['trovo']))
   $myCliID = $jAuth['trovo']['client_id'];
 }
 if ($myCliID === false)
 {
  http_response_code(500);
  exit(json_encode(array('error' => true, 'message' => 'Trovo API Unavailable')));
 }

 if (!array_key_exists($AUTH_HEADER, $_SERVER))
 {
  http_response_code(401);
  exit(json_encode(array('error' => true, 'message' => 'Missing Authorization')));
 }

 $cliID = false;
 foreach ($cliHdrs as $k => $v)
 {
  if (strtolower($k) !== 'client-id')
   continue;
  $cliID = $v;
  break;
 }
 if (!$cliID)
 {
  http_response_code(401);
  exit(json_encode(array('error' => true, 'message' => 'Missing Authorization')));
 }

 if ($cliID !== $myCliID)
 {
  http_response_code(401);
  exit(json_encode(array('error' => true, 'message' => 'Invalid Authorization')));
 }

 $oAuth = $_SERVER[$AUTH_HEADER];
 if (strlen($oAuth) !== 38 || substr($oAuth, 0, 6) !== 'OAuth ')
 {
  http_response_code(401);
  exit(json_encode(array('error' => true, 'message' => 'Invalid Authorization')));
 }

 $info = getInfo($cliID, $oAuth);
 if (!$info)
 {
  http_response_code(403);
  exit(json_encode(array('error' => true, 'message' => 'Invalid Authorization')));
 }

 if (!array_key_exists('client_ID', $info) || $info['client_ID'] !== $myCliID)
 {
  http_response_code(401);
  exit(json_encode(array('error' => true, 'message' => 'Invalid Authorization')));
 }

 if (!array_key_exists('uid', $info))
 {
  http_response_code(401);
  exit(json_encode(array('error' => true, 'message' => 'Invalid Authorization')));
 }

 $hHdrs = array();
 $hHdrs[] = 'Accept: */*';
 $hHdrs[] = 'Content-Type: text/plain';
 $hHdrs[] = 'Origin: https://trovo.live';
 $hHdrs[] = 'Referer: https://trovo.live/';
 $hHdrs[] = 'Sec-Fetch-Dest: empty';
 $hHdrs[] = 'Sec-Fetch-Mode: cors';
 $hHdrs[] = 'Sec-Fetch-Site: same-site';
 $hHdrs[] = 'Cookie: uid='.$info['uid'];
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

 $u = addrOf('trovo', 'gql').'?'.http_build_query(array('qid' => dechex(random_int(0, 0xFFFFFFFFF))));
 $ch = curl_init($u);
 $send = file_get_contents('php://input');
 $headers = array();
 curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
 curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 6);
 curl_setopt($ch, CURLOPT_TIMEOUT, 6);
 curl_setopt($ch, CURLOPT_HTTPHEADER, $hHdrs);
 curl_setopt($ch, CURLOPT_POST, true);
 curl_setopt($ch, CURLOPT_POSTFIELDS, $send);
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