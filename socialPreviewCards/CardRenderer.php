<?php
namespace APP\plugins\generic\socialPreviewCards;

/** Render on the journal server, using the OJS distribution's FreeSerif and Lato fonts. */
final class CardRenderer
{
    private const VERSION = 'v1';
    private const SERIF = '/lib/pkp/lib/vendor/mpdf/mpdf/ttfonts/FreeSerif.ttf';
    private const BOLD = '/lib/pkp/lib/vendor/mpdf/mpdf/ttfonts/FreeSerifBold.ttf';
    private const SANS = '/plugins/themes/default/fonts/lato-v17-latin-ext_latin-regular.ttf';
    private const HEAVY = '/plugins/themes/default/fonts/lato-v17-latin-ext_latin-900.ttf';
    private int $bg, $light, $ink, $accent, $muted;
    private $canvas;
    private string $root;
    private function __construct(private array $style)
    {
        $this->root = dirname(__DIR__,3);
        foreach ([self::SERIF,self::SANS,self::BOLD,self::HEAVY] as $font) {
            if (!is_readable($this->root.$font)) throw new \RuntimeException('Missing typeface');
        }
        $this->bg = hexdec(substr($style['background'], 1));
        $this->accent = hexdec(substr($style['accent'], 1));
        $luminance = 0;
        foreach ([16=>.2126, 8=>.7152, 0=>.0722] as $shift=>$weight) {
            $v = (($this->bg >> $shift) & 255) / 255;
            $luminance += $weight * ($v <= .04045 ? $v/12.92 : (($v+.055)/1.055)**2.4);
        }
        $this->ink = $luminance > .179 ? 0x030808 : 0xffffff;
        $this->light = self::blend($this->bg, $this->accent, .13);
        $this->muted = self::blend($this->bg, $this->ink, .90);
        $this->canvas = imagecreatetruecolor(2400,1260);
    }

    public static function image(string $dir,array $style,string $title,string $authors='',string $label=''): string
    {
        $key = hash('sha256',implode("\0",[self::VERSION,json_encode($style),$style['logo'] ? filemtime($style['logo']) : 0,$title,$authors,$label]));
        $file = 'card-'.substr($key,0,20).'.jpg';
        if (is_file($dir.$file)) return $file;
        if (!is_writable($dir)) throw new \RuntimeException('Card cache unavailable');
        $tmp = $dir.'.'.bin2hex(random_bytes(12)).'.tmp';
        try {
            $layout = new self($style);
            $layout->draw($title,$authors,$label,hexdec(substr($key,0,4))/65535);
            $out = imagecreatetruecolor(1200,630);
            imagecopyresampled($out,$layout->canvas,0,0,0,0,1200,630,2400,1260);
            if (!imagejpeg($out,$tmp,90) || filesize($tmp)<10000 || !chmod($tmp,0644)
                || !rename($tmp,$dir.$file)) throw new \RuntimeException('Unable to save card');
        } finally {
            if (is_file($tmp)) unlink($tmp);
        }
        return $file;
    }

    private static function blend(int $a,int $b,float $t): int
    {
        $rgb=0;
        foreach ([16,8,0] as $n) $rgb |= ((int)round((($a>>$n)&255)*(1-$t)+(($b>>$n)&255)*$t))<<$n;
        return $rgb;
    }
    private function disc(float $x,float $y,float $d,int $color): void
    {
        imagefilledellipse($this->canvas,round(2*$x),round(2*$y),round(2*$d),round(2*$d),$color);
    }

    // A setting sun, flowing threads and choice points echo the journal's home page.
    private function illustration(float $seed): void
    {
        $im=$this->canvas;
        for ($x=0;$x<2400;$x++) {
            $t=min(1,$x/2250);
            imageline($im,$x,0,$x,1259,self::blend($this->bg,$this->light,$t*$t));
        }
        $cy=205+54*$seed;
        $cx=986;
        $radius=129;
        for ($i=-258;$i<=258;$i++) {
            $dx=round(sqrt(258**2-$i**2));
            $color=self::blend(self::blend($this->accent, 0xffffff, .40),$this->accent,($i+258)/516);
            if ($i>0 && ($i%12)<1+floor($i/48)) $color=$this->light;
            imageline($im,$cx*2-$dx,round($cy*2)+$i,$cx*2+$dx,round($cy*2)+$i,$color);
        }
        for ($i=0;$i<4;$i++) {
            $d=4*($radius+14+9*$i);
            imageellipse($im,2*$cx,round(2*$cy),$d,$d,self::blend($this->bg,$this->ink,.25));
        }
        if ($this->style['layout'] === 'orbit') {
            for ($i=0; $i<23; ++$i) {
                imageellipse($im, 2190, 1030, 850-$i*28, 850-$i*28, self::blend($this->light,$this->ink,.4));
            }
            return;
        }
        $curve=static function ($x,$t) use ($seed) {
            $u=($x-650)/550;
            return 580-260*$u+($t-0.5)*(350+125*sin($u*8+3*$seed))
                + (70+20*$seed)*sin(7*$u-3.7*$t+3*$seed)-120*$u*$u;
        };
        imagesetthickness($im,3);
        for ($i=0;$i<50;$i++) {
            $t=$i/49;
            $c=self::blend(self::blend($this->bg,$this->ink,.27),$this->muted,0.5+0.5*cos(6*$t+1.5));
            for ($x=494;$x<=1200;$x+=4) {
                $y=$curve($x,$t);
                $prev=$curve($x-4,$t);
                $fade=max(0,min(1,($x-746+max(0,$y-500)*1.7)/181));
                if ($fade<=0) continue;
                $color=self::blend(self::blend($this->bg,$this->light,min(1,($x/1125)**2)),$c,$fade);
                imageline($im,($x-4)*2,round($prev*2),$x*2,round($y*2),$color);
            }
        }
        imagesetthickness($im,4);
        foreach ([.31,.73] as $i=>$t) {
            for ($x=786;$x<=1200;$x+=3) {
                $y=$curve($x,$t);
                imageline($im,($x-3)*2,round($curve($x-3,$t)*2),$x*2,round($y*2),
                    self::blend($this->light,$i?$this->accent:$this->ink,min(1,($x-786)/100)));
            }
            foreach (($i?[930,1120]:[871,1049]) as $x) {
                $y=$curve($x,$t);
                $this->disc($x,$y,24,$this->light);
                $this->disc($x,$y,17,$i?$this->accent:$this->ink);
                $this->disc($x,$y,8,$this->light);
            }
        }
    }

    private function width(string $s,string $font,int $px): float
    {
        $box=imagettfbbox(1.5*$px,0,$this->root.$font,$s);
        return ($box[2]-$box[0])/2;
    }
    private function text(string $s,string $font,int $px,float $x,float $baseline,int $color): void
    {
        imagettftext($this->canvas,1.5*$px,0,round($x*2),round($baseline*2),$color,$this->root.$font,$s);
    }

    // Prefer balanced lines and leave room for the author list even on long titles.
    private function fit(string $s,string $font,int $max,int $min,int $width,int $height,int $limit): array
    {
        if ($s==='') return [0,[],0];
        $s=mb_substr($s,0,500);
        for ($px=$max;$px>=$min;$px-=2) {
            $leading=(int)round(1.12*$px);
            $count=min($limit,(int)floor($height/$leading));
            $join=$font===self::SANS && str_contains($s,', ') ? ', ' : ' ';
            $lines=[];
            $row='';
            $parts=explode($join,$s);
            foreach ($parts as $i=>$word) {
                if ($join===', ' && $i<count($parts)-1) $word.=',';
                $test=trim($row.' '.$word);
                if ($row!=='' && $this->width($test,$font,$px)>$width) {
                    $lines[]=$row;
                    $row=$word;
                } else $row=$test;
            }
            $lines[]=$row;
            $ok=count($lines)<=$count;
            foreach ($lines as $line) if ($this->width($line,$font,$px)>$width) $ok=false;
            if (!$ok && $px-2>=$min) continue;
            if (!$ok) {
                $lines=array_slice($lines,0,$count);
                foreach ($lines as $i=>$line) {
                    if ($i!==$count-1 && $this->width($line,$font,$px)<=$width) continue;
                    while ($line!=='' && $this->width($line.'…',$font,$px)>$width) $line=mb_substr($line,0,-1);
                    $lines[$i]=rtrim($line).'…';
                    $lines=array_slice($lines,0,$i+1);
                    break;
                }
            }
            for ($i=count($lines)-1;$i>0;$i--) {
                while (str_contains($lines[$i-1],$join)) {
                    $pos=strrpos($lines[$i-1],$join)+strlen($join)-1;
                    $a=substr($lines[$i-1],0,$pos);
                    $b=substr($lines[$i-1],$pos+1).' '.$lines[$i];
                    if ($this->width($b,$font,$px)>$width || $this->width($b,$font,$px)>$this->width($a,$font,$px)*1.18) break;
                    $lines[$i-1]=$a; $lines[$i]=$b;
                }
            }
            return [$px,$lines,$leading];
        }
        throw new \LogicException('Text size');
    }

    private function logo(): float
    {
        $path = $this->style['logo'];
        if (!$path || !($size = @getimagesize($path)) || $size[0]*$size[1] > 5000000) return 0;
        if (!in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) return 0;
        $source = @imagecreatefromstring(file_get_contents($path));
        if (!$source) return 0;
        $scale = min(380/$size[0], 130/$size[1]);
        $w = round($scale*$size[0]);
        $h = round($scale*$size[1]);
        imagecopyresampled($this->canvas, $source, 130, round(149-$h/2), 0, 0, $w, $h, $size[0], $size[1]);
        return $w/2;
    }

    private function draw(string $title,string $authors,string $label,float $seed): void
    {
        $this->illustration($seed);
        $width = $this->logo();
        if (!$width && $this->style['mark']) {
            [$size, $lines] = $this->fit($this->style['mark'], self::BOLD, 60, 24, 210, 80, 1);
            $this->text($lines[0], self::BOLD, $size, 64, 75+$size*.34, $this->ink);
            $width = $this->width($lines[0], self::BOLD, $size);
            $this->disc(74+$width, 75+$size*.25, 10, $this->accent);
            $width += 20;
        }
        $x = $width ? 86+$width : 64;
        [$size,$lines,$leading] = $this->fit($this->style['name'], self::SERIF, 32, 21, 740-$x, 77, 2);
        $y = 75 + $size*.32 - (count($lines)-1)*$leading/2;
        foreach ($lines as $line) {
            $this->text($line, self::SERIF, $size, $x, $y, $this->ink);
            $y += $leading;
        }
        $font = $this->style['font']==='sans' ? self::HEAVY : self::SERIF;
        [$ap,$al,$ah]=$this->fit($authors,self::SANS,28,20,692,80,3);
        $height=$ah*count($al)+($authors ? 21 : 0);
        [$tp,$tl,$th]=$this->fit($title,$font,88,34,692,365-$height,6);
        $y=327-($height+$th*count($tl))/2;
        foreach ($tl as $s) {
            $this->text($s,$font,$tp,63,$y+$tp*.83,$this->ink);
            $y+=$th;
        }
        $y+=21;
        foreach ($al as $s) {
            $this->text($s,self::SANS,$ap,66,$y+$ap*.8,$this->muted);
            $y+=$ah;
        }
        imagefilledrectangle($this->canvas,134,1124,212,1129,$this->accent);
        $footer = implode('  ·  ', array_filter([$label, $this->style['line']]));
        if ($footer) {
            [$px,$lines]=$this->fit(mb_strtoupper($footer),self::HEAVY,21,15,620,38,1);
            $this->text($lines[0],self::HEAVY,$px,124,572,$this->ink);
        }
    }
}
