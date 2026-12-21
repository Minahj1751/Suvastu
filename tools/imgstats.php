<?php
$im = @imagecreatefromwebp($argv[1]);
if (!$im) { echo "no gd/webp\n"; exit(1); }
$w = imagesx($im); $h = imagesy($im);
$r=$g=$b=$n=0; $min=255; $max=0;
for ($x=0;$x<$w;$x+=2){ for($y=0;$y<$h;$y+=1){
    $c = imagecolorat($im,$x,$y);
    $a = ($c>>24)&0x7F;
    if ($a>60){
        $rr=($c>>16)&0xFF; $gg=($c>>8)&0xFF; $bb=$c&0xFF;
        $lum=($rr+$gg+$bb)/3;
        if($lum<$min)$min=$lum; if($lum>$max)$max=$lum;
        $r+=$rr;$g+=$gg;$b+=$bb;$n++;
    }
}}
echo "size={$w}x{$h} samples=$n avg=".round($r/$n).",".round($g/$n).",".round($b/$n)." lumMin=".round($min)." lumMax=".round($max)."\n";
