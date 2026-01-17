<?php
 function redirectTo($redirURI)
 {
  $ver = 1.0;
  if (array_key_exists('SERVER_PROTOCOL', $_SERVER))
  {
   $proto = $_SERVER['SERVER_PROTOCOL'];
   if (substr($proto, 0, 5) == 'HTTP/')
    $ver = floatval(substr($proto, 5));
  }
  if ($ver >= 1.1)
   http_response_code(307);
  else
   http_response_code(302);
  header('Location: '.$redirURI);
  $contents = "<!doctype html>\n";
  $contents.= "<html lang=\"en\">\n";
  $contents.= " <head>\n";
  $contents.= "  <meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />\n";
  $contents.= "  <title>Redirecting...</title>\n";
  $contents.= " </head>\n";
  $contents.= " <body>\n";
  $contents.= "  Redirecting to &lt;<a href=\"$redirURI\">$redirURI</a>&gt;...";
  $contents.= "  <script>window.location = \"$redirURI\";</script>\n";
  $contents.= " </body>\n";
  $contents.= "</html>";
  exit($contents);
 }
?>