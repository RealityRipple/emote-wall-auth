<?php
/* RadioGatun[32]
 * Copyright (c) 2010-2020 Sam Trenholme
 * 
 * TERMS
 *
 * Redistribution and use in source and binary forms, with or without
 * modification, are permitted provided that the following conditions
 * are met:
 * 
 * 1. Redistributions of source code must retain the above copyright
 *    notice, this list of conditions and the following disclaimer.
 * 2. Redistributions in binary form must reproduce the above copyright
 *    notice, this list of conditions and the following disclaimer in the
 *    documentation and/or other materials provided with the distribution.
 * 
 * This software is provided 'as is' with no guarantees of correctness or
 * fitness for purpose.
 */
 function radioGatun32($o)
 {
  $input = json_encode($o);
  $ab = ['a' => [], 'b' => [], 'p' => 1];
  for ($c = 0; $c < 19; $c++)
  {
   $ab['a'][] = 0;
  }
  for ($c = 0; $c < 39; $c++)
  {
   $ab['b'][] = 0;
  }
  $s = [];
  for ($v = 0; $v <= strlen($input);)
  {
   for ($c = 0; $c < 3; $c++)
   {
    $s[$c] = 0;
   }
   for ($r = 0; $r < 3; $r++)
   {
    for ($q = 0; $q < 4; $q++)
    {
     if ($v >= strlen($input))
     {
      $s[$r] |= (1 << ($q * 8));
      for ($c = 0; $c < 3; $c++)
      {
       $ab['b'][$c * 13] ^= $s[$c];
       $ab['a'][16 + $c] ^= $s[$c];
      }
      for ($c = 0; $c < 18; $c++)
      {
       beltmill($ab);
      }
      print_r($ab);
      return fmt64($ab);
     }
     $x = ord($input[$v]);
     $x &= 0xFF;
     $v++;
     $s[$r] |= ($x << ($q * 8));
    }
   }
   for ($c = 0; $c < 3; $c++)
   {
    $ab['b'][$c * 13] ^= $s[$c];
    $ab['a'][16 + $c] ^= $s[$c];
   }
   beltmill($ab);
  }
  for ($c = 0; $c < 16; $c++)
  {
   beltmill($ab);
  }
  print_r($ab);
  return fmt64($ab);
 }

 function beltmill(&$ab)
 {
  $q = [];
  for ($c = 0; $c < 3; $c++)
  {
   $q[] = $ab['b'][$c * 13 + 12];
  }
  for ($i = 12; $i > 0; $i--)
  {
   for ($c = 0; $c < 3; $c++)
   {
    $ab['b'][$c * 13 + $i] = $ab['b'][$c * 13 + $i - 1];
   }
  }
  for ($c = 0; $c < 3; $c++)
  {
   $ab['b'][$c * 13] = $q[$c];
  }
  for ($c = 0; $c < 12; $c++)
  {
   $n = $c + 1 + (($c % 3) * 13);
   $ab['b'][$n] ^= $ab['a'][$c + 1];
  }
  $ap = [];
  for ($c = 0; $c < 19; $c++)
  {
   $y = ($c * 7) % 19;
   $r = ((($c * $c) + $c) / 2) % 32;
   $x = $ab['a'][$y] ^ ($ab['a'][($y + 1) % 19] | ($ab['a'][($y + 2) % 19] ^ 0xFFFFFFFF));
   $ap[$c] = rrr($x, $r) | ($x << (32 - $r));
  }
  for ($c = 0; $c < 19; $c++)
  {
   $ab['a'][$c] = $ap[$c] ^ $ap[($c + 1) % 19] ^ $ap[($c + 4) % 19];
  }
  $ab['a'][0] ^= 1;
  for ($c = 0; $c < 3; $c++)
  {
   $ab['a'][$c + 13] ^= $q[$c];
  }
 }

 function nextword(&$ab)
 {
  $z = $ab['a'][$ab['p']];
  if ($z < 0)
   $z += 0x100000000;
  $ab['p']++;
  if ($ab['p'] > 2)
  {
   $ab['p'] = 1;
   beltmill($ab);
  }
  return $z;
 }

 function rng(&$ab)
 {
  $r = nextword($ab);
  return rrr(($r & 0xff000000), 24) |
         rrr(($r & 0x00ff0000),  8) |
         (($r & 0x0000ff00) << 8) |
         (($r & 0x000000ff) << 24);
 }

 function u8ToBase64($bytes)
 {
  $binary = '';
  for ($i = 0; $i < count($bytes); $i++)
  {
   $binary .= chr($bytes[$i]);
  }
  return str_replace(['/', '+', '='], ['_', '-', ''], base64_encode($binary));
 }

 function fmt64(&$ab)
 {
  $a = [];
  for ($i = 0; $i < 8; $i++)
  {
   $z = rng($ab);
   if ($z < 0)
    $z += 0x100000000;
   $a[] = $z;
  }
  $b8 = [];
  for ($i = 0; $i < count($a); $i++)
  {
   $b8[] = ($a[$i] & 0xFF);
   $b8[] = ($a[$i] & 0xFF00) >> 8;
   $b8[] = ($a[$i] & 0xFF0000) >> 16;
   $b8[] = ($a[$i] & 0xFF000000) >> 24;
  }
  return u8ToBase64($b8);
 }

 function rrr($v, $n)
 {
  return ($v & 0xFFFFFFFF) >> ($n & 0x1F);
 }
?>