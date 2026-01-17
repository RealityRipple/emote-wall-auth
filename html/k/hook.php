<?php
 $PATH_BASE = '../../';
 $JSON_AUTH = $PATH_BASE.'data/auth.json';
 $PEM_KICK = $PATH_BASE.'data/k.pub';

 require_once($PATH_BASE.'inc/rg32.php.inc');

 $raw_headers = apache_request_headers();
 $raw_post_data = file_get_contents('php://input');

 if (!array_key_exists('Kick-Event-Message-Id', $raw_headers))
 {
  http_response_code(403);
  exit('Invalid Header');
 }
 if (!array_key_exists('Kick-Event-Subscription-Id', $raw_headers))
 {
  http_response_code(403);
  exit('Invalid Header');
 }
 if (!array_key_exists('Kick-Event-Signature', $raw_headers))
 {
  http_response_code(403);
  exit('Invalid Header');
 }
 if (!array_key_exists('Kick-Event-Message-Timestamp', $raw_headers))
 {
  http_response_code(403);
  exit('Invalid Header');
 }
 if (!array_key_exists('Kick-Event-Type', $raw_headers))
 {
  http_response_code(403);
  exit('Invalid Header');
 }
 if (!array_key_exists('Kick-Event-Version', $raw_headers))
 {
  http_response_code(403);
  exit('Invalid Header');
 }

 $v = base64_decode($raw_headers['Kick-Event-Signature'], true);
 $evid = $raw_headers['Kick-Event-Message-Id'];
 $evts = $raw_headers['Kick-Event-Message-Timestamp'];
 $chk = $evid.'.'.$evts.'.'.$raw_post_data;
 $pub = file_get_contents($PEM_KICK);
 if ($pub === false)
 {
  http_response_code(503);
  exit('Kick API Unavailable');
 }
 $key = openssl_pkey_get_public($pub);
 $r = openssl_verify($chk, $v, $key, OPENSSL_ALGO_SHA256);
 if ($r !== 1)
 {
  http_response_code(403);
  exit('Invalid Signature');
 }

 $evtp = $raw_headers['Kick-Event-Type'];
 $evsb = $raw_headers['Kick-Event-Subscription-Id'];

 $jData = json_decode($raw_post_data, true);
 if (!$jData)
 {
  http_response_code(403);
  exit('Invalid Data');
 }
 if (!array_key_exists('broadcaster', $jData))
 {
  http_response_code(403);
  exit('Invalid Data');
 }
 if (!array_key_exists('channel_slug', $jData['broadcaster']))
 {
  http_response_code(403);
  exit('Invalid Data');
 }
 if (!array_key_exists('user_id', $jData['broadcaster']))
 {
  http_response_code(403);
  exit('Invalid Data');
 }
 $bcid = $jData['broadcaster']['user_id'];

 $oSend = array();
 $subSalt = str_replace(['/', '+', '='], ['_', '-', ''], base64_encode(random_bytes(32)));
 $evsHash = radioGatun32(['salt' => $subSalt, 'sub' => $evsb]);
 $subHash = radioGatun32(['hash' => $evsHash, 'user' => $bcid]);
 $oSend['sub'] = array();
 $oSend['sub']['bin'] = $subHash;
 $oSend['sub']['salt'] = $subSalt;
 if (!array_key_exists('follower', $jData))
 {
  http_response_code(403);
  exit('Invalid Data');
 }
 $oEnc = array();
 $oEnc['evid'] = $evid;
 if (!array_key_exists('is_anonymous', $jData['follower']) || $jData['follower']['is_anonymous'] !== true)
 {
  if (array_key_exists('user_id', $jData['follower']))
   $oEnc['id'] = $jData['follower']['user_id'];
  if (array_key_exists('username', $jData['follower']))
   $oEnc['name'] = $jData['follower']['username'];
  if (array_key_exists('channel_slug', $jData['follower']))
   $oEnc['slug'] = $jData['follower']['channel_slug'];
 }
 $enc = json_encode($oEnc, JSON_FORCE_OBJECT);

 $valSalt = str_replace(['/', '+', '='], ['_', '-', ''], base64_encode(random_bytes(32)));
 $evvHash = radioGatun32(['salt' => $valSalt, 'sub' => $evsb]);
 $valHash = radioGatun32(['hash' => $evvHash, 'user' => $bcid]);
 $aadSalt = str_replace(['/', '+', '='], ['_', '-', ''], base64_encode(random_bytes(32)));
 $evaHash = radioGatun32(['aad' => $aadSalt, 'sub' => $evsb]);
 $aadHash = radioGatun32(['hash' => $evaHash, 'bin' => $subHash]);
 $lenIV = openssl_cipher_iv_length('aes-256-gcm');
 $valIV = openssl_random_pseudo_bytes($lenIV);
 $valTag = '';
 $key = base64_decode(str_replace(['_', '-'], ['/', '+'], $valHash), true);
 $aad = base64_decode(str_replace(['_', '-'], ['/', '+'], $aadHash), true);
 $valBin = openssl_encrypt($enc, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $valIV, $valTag, $aad, 16);
 if (!$valBin)
 {
  http_response_code(500);
  exit('AES Failure');
 }

 $oSend['value'] = array();
 $oSend['value']['bin'] = str_replace(['/', '+', '='], ['_', '-', ''], base64_encode($valBin));
 $oSend['value']['salt'] = $valSalt;
 $oSend['value']['vector'] = str_replace(['/', '+', '='], ['_', '-', ''], base64_encode($valIV));
 $oSend['value']['tag'] = str_replace(['/', '+', '='], ['_', '-', ''], base64_encode($valTag));
 $oSend['value']['aad'] = $aadSalt;
 $send = json_encode($oSend, JSON_FORCE_OBJECT);

 $jAuth = json_decode(file_get_contents($JSON_AUTH), true);
 if (!$jAuth)
 {
  http_response_code(503);
  exit('API Unavailable');
 }
 if (!array_key_exists('twitch', $jAuth))
 {
  http_response_code(503);
  exit('Twitch API Unavailable');
 }
 if (!array_key_exists('kick_events', $jAuth['twitch']))
 {
  http_response_code(503);
  exit('KickEvents API Unavailable');
 }
 if (!array_key_exists('client_id', $jAuth['twitch']['kick_events']) ||
     !array_key_exists('access_token', $jAuth['twitch']['kick_events']) ||
     !array_key_exists('channel_id', $jAuth['twitch']['kick_events']))
 {
  http_response_code(503);
  exit('KickEvents API Unavailable');
 }

 $hHdrs = array();
 $hHdrs[] = 'Client-Id: '.$jAuth['twitch']['kick_events']['client_id'];
 $hHdrs[] = 'Authorization: Bearer '.$jAuth['twitch']['kick_events']['access_token'];
 $hHdrs[] = 'Content-Type: application/json';
 $vars = array(
  'broadcaster_id' => $jAuth['twitch']['kick_events']['channel_id'],
  'sender_id' => $jAuth['twitch']['kick_events']['channel_id'],
  'message' => $send
 );

 $ch = curl_init('https://api.twitch.tv/helix/chat/messages');
 curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
 curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 6);
 curl_setopt($ch, CURLOPT_TIMEOUT, 6);
 curl_setopt($ch, CURLOPT_HTTPHEADER, $hHdrs);
 curl_setopt($ch, CURLOPT_POST, true);
 curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($vars));
 curl_exec($ch);
?>