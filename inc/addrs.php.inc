<?php
 $JSON_ADDR = __DIR__.'/../data/addr.json';

 $ADDR_BARE = array(
  'global' => array(
   'host' =>     'realityripple.com',
   'home' =>     'https://realityripple.com/Tools/Twitch/EmoteWall',
   'twitch' =>   'https://ew.realityripple.com/t/login',
   'youtube' =>  'https://ew.realityripple.com/yt/login',
   'kick' =>     'https://ew.realityripple.com/k/login',
   'trovo' =>    'https://ew.realityripple.com/tl/login',
   'return' =>   'https://ew.realityripple.com'
  ),
  'twitch' => array(
   'login' =>    'https://id.twitch.tv/oauth2/authorize',
   'refresh' =>  'https://id.twitch.tv/oauth2/token',
   'validate' => 'https://id.twitch.tv/oauth2/validate',
   'helix' =>    'https://api.twitch.tv/helix/'
  ),
  'youtube' => array(
   'login' =>    'https://accounts.google.com/o/oauth2/v2/auth',
   'refresh' =>  'https://oauth2.googleapis.com/token',
   'channel' =>  'https://www.googleapis.com/youtube/v3/channels?part=snippet%2Cstatistics&mine=true',
   'revoke' =>   'https://oauth2.googleapis.com/revoke'
  ),
  'kick' => array(
   'login' =>    'https://id.kick.com/oauth/authorize',
   'refresh' =>  'https://id.kick.com/oauth/token',
   'channel' =>  'https://api.kick.com/public/v1/channels'
  ),
  'trovo' => array(
   'login' =>    'https://open.trovo.live/page/login.html',
   'auth' =>     'https://open-api.trovo.live/openplatform/exchangetoken',
   'refresh' =>  'https://open-api.trovo.live/openplatform/refreshtoken',
   'channel' =>  'https://open-api.trovo.live/openplatform/getusers',
   'validate' => 'https://open-api.trovo.live/openplatform/validate',
   'gql' =>      'https://api-web.trovo.live/graphql'
  ),
  'streamelements' => array(
   'refresh' =>  'https://api.streamelements.com/oauth2/token'
  )
 );

 function addrOf($grp, $val)
 {
  $jAddr = @json_decode(file_get_contents($GLOBALS['JSON_ADDR']), true);
  if (!$jAddr)
   return addrBare($grp, $val);
  if (!array_key_exists($grp, $jAddr))
   return addrBare($grp, $val);
  if (!array_key_exists($val, $jAddr[$grp]))
   return addrBare($grp, $val);
  return $jAddr[$grp][$val];
 }

 function addrBare($grp, $val)
 {
  $fallback = $GLOBALS['ADDR_BARE']['global']['return'];
  if (!array_key_exists($grp, $GLOBALS['ADDR_BARE']))
   return $fallback;
  if (!array_key_exists($val, $GLOBALS['ADDR_BARE'][$grp]))
   return $fallback;
  return $GLOBALS['ADDR_BARE'][$grp][$val];
 }
?>