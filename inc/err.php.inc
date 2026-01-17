<?php
 function errJSON($type, $details = null)
 {
  //req net api svc auth
  //403 502 400 503 401
  $code = 500;
  switch ($type)
  {
   case 'req':
    $code = 403;
    break;
   case 'net':
    $code = 502;
    break;
   case 'api':
    $code = 400;
    break;
   case 'svc':
    $code = 503;
    break;
   case 'auth':
    $code = 401;
    break;
  }
  http_response_code($code);
  header('Content-Type: application/json');
  exit(json_encode(array('error' => $type, 'error_details' => $details), JSON_PRETTY_PRINT | JSON_FORCE_OBJECT));
 }

 function errHTML($type, $details = null)
 {
  //req net api svc auth
  //403 502 400 503 401
  $code = 500;
  $data = 'Server Error';
  switch ($type)
  {
   case 'req':
    $code = 403;
    $data = 'Invalid Request';
    break;
   case 'net':
    $code = 502;
    $data = 'Network Error';
    break;
   case 'api':
    $code = 400;
    $data = 'API Error';
    break;
   case 'svc':
    $code = 503;
    $data = 'Service Error';
    break;
   case 'auth':
    $code = 401;
    $data = 'Authentication Error';
    break;
  }
  http_response_code($code);
  header('Content-Type: text/html');
  $contents = "<!doctype html>\n";
  $contents.= "<html lang=\"en\">\n";
  $contents.= " <head>\n";
  $contents.= "  <meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />\n";
  $contents.= "  <title>$data</title>\n";
  $contents.= " </head>\n";
  $contents.= " <body>\n";
  $contents.= "  Error $code:<br>\n";
  $contents.= "  $data";
  if (!empty($details))
   $contents.= "<br>\n  $details\n";
  $contents.= " </body>\n";
  $contents.= "</html>";
  exit($contents);
 }

 function errHTTP($code)
 {
  $httpCodes = array(
   '400' => 'Bad Request',
   '401' => 'Unauthorized',
   '402' => 'Payment Required',
   '403' => 'Forbidden',
   '404' => 'Not Found',
   '405' => 'Method Not Allowed',
   '406' => 'Not Acceptable',
   '407' => 'Proxy Authentication Required',
   '408' => 'Request Timeout',
   '409' => 'Conflict',
   '410' => 'Gone',
   '411' => 'Length Required',
   '412' => 'Precondition Failed',
   '413' => 'Request Entity Too Large',
   '414' => 'Request-URI Too Long',
   '415' => 'Unsupported Media Type',
   '416' => 'Requested Range Not Satisfiable',
   '417' => 'Expectation Failed',
   '500' => 'Internal Server Error',
   '501' => 'Not Implemented',
   '502' => 'Bad Gateway',
   '503' => 'Service Unavailable',
   '504' => 'Gateway Timeout',
   '505' => 'HTTP Version Not Supported'
  );
  if (array_key_exists($code, $httpCodes))
   return 'HTTP '.$code.': '.$httpCodes[$code];
  return 'Empty response (HTTP '.$code.')';
 }
?>