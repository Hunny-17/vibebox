<?php

final class AudioDsp
{
    public const RATE=12000;
    public const WINDOW=1024;
    public const SAMPLE_SECONDS=18;
    private const MAJOR=[6.35,2.23,3.48,2.33,4.38,4.09,2.52,5.19,2.39,3.66,2.29,2.88];
    private const MINOR=[6.33,2.68,3.52,5.38,2.60,3.53,2.54,4.75,3.98,2.69,3.34,3.17];

    private static function power(array $pcm, int $offset): array
    {
        static $reverse=null,$hann=[],$twiddles=[];
        $n=self::WINDOW;
        if ($reverse===null) {
            $reverse=[0];
            for ($i=1;$i<$n;$i++) $reverse[$i]=($reverse[$i>>1]>>1)|(($i&1)?$n>>1:0);
            for ($i=0;$i<$n;$i++) $hann[$i]=.5-.5*cos(2*M_PI*$i/($n-1));
            for ($len=2;$len<=$n;$len*=2) for ($j=0;$j<$len/2;$j++) {
                $angle=-2*M_PI*$j/$len;
                $twiddles[$len][$j]=[cos($angle),sin($angle)];
            }
        }
        $imag=array_fill(0,$n,0.0);
        $real=$imag;
        for ($i=0;$i<$n;$i++) $real[$reverse[$i]]=$pcm[$offset+$i]*$hann[$i];
        for ($len=2;$len<=$n;$len*=2) {
            $half=intdiv($len,2);
            for ($k=0;$k<$n;$k+=$len) {
                foreach ($twiddles[$len] as $j=>[$c,$s]) {
                    $a=$k+$j;$b=$a+$half;
                    $r=$real[$b]*$c-$imag[$b]*$s;
                    $v=$real[$b]*$s+$imag[$b]*$c;
                    $real[$b]=$real[$a]-$r;$imag[$b]=$imag[$a]-$v;
                    $real[$a]+=$r;$imag[$a]+=$v;
                }
            }
        }
        $spectrum=[];
        for ($i=1;$i<=$n/2;$i++) $spectrum[$i]=$real[$i]**2+$imag[$i]**2;
        return $spectrum;
    }

    private static function tempo(array $onset): array
    {
        $n=count($onset);
        if ($n<440 || ($maximum=max($onset))<.08) return [];
        $peaks=0;
        $floor=max(.08,$maximum*.12);
        for ($i=1;$i<$n-1;$i++) if ($onset[$i]>$floor && $onset[$i]>$onset[$i-1] && $onset[$i]>=$onset[$i+1]) $peaks++;
        if ($peaks<4) return [];
        // A small smoothing kernel keeps sub-frame beat alignment from favoring multi-beat multiples.
        $envelope=[];
        for ($i=0;$i<$n;$i++) $envelope[$i]=($onset[$i-2] ?? 0)+2*($onset[$i-1] ?? 0)
            +3*$onset[$i]+2*($onset[$i+1] ?? 0)+($onset[$i+2] ?? 0);
        $scores=[];
        for ($lag=27;$lag<=139;$lag++) {
            $dot=$a=$b=0;
            for ($i=$lag;$i<$n;$i++) {
                $x=$envelope[$i];$y=$envelope[$i-$lag];
                $dot+=$x*$y;$a+=$x*$x;$b+=$y*$y;
            }
            $scores[$lag]=$a && $b?$dot/sqrt($a*$b):0;
        }
        $local=[];
        for ($lag=29;$lag<=137;$lag++) if ($scores[$lag]>=$scores[$lag-1] && $scores[$lag]>$scores[$lag+1]) $local[$lag]=$scores[$lag];
        if (!$local || max($local)<.40) return [];
        $best=max($local);
        // Prefer the first strong recurrence, not an arbitrary folded BPM range.
        foreach ($local as $lag=>$score) {
            if ($score<$best*.83) continue;
            $twice=$lag*2;
            $double=max($scores[$twice-1] ?? 0,$scores[$twice] ?? 0,$scores[$twice+1] ?? 0);
            if ($double>$score+.18) continue;
            $left=$scores[$lag-1];$right=$scores[$lag+1];
            $curvature=$left-2*$score+$right;
            $fraction=$curvature<0?max(-.5,min(.5,.5*($left-$right)/$curvature)):0;
            return ['bpm'=>6000/($lag+$fraction),'tempoStrength'=>$score];
        }
        return [];
    }

    private static function key(array $chroma): array
    {
        $total=array_sum($chroma);
        if (!$total) return [];
        $mean=$total/12;
        $spread=sqrt(array_sum(array_map(static fn ($x)=>($x-$mean)**2,$chroma)));
        if ($spread<$total*.105) return [];
        $scores=[];
        foreach (['major'=>self::MAJOR,'minor'=>self::MINOR] as $mode=>$profile) {
            $profileMean=array_sum($profile)/12;
            $profile=array_map(static fn ($x)=>$x-$profileMean,$profile);
            $norm=sqrt(array_sum(array_map(static fn ($x)=>$x*$x,$profile)))*$spread;
            foreach (explode(' ','C C# D D# E F F# G G# A A# B') as $root=>$note) {
                $dot=0.0;
                for ($i=0;$i<12;$i++) $dot+=($chroma[($i+$root)%12]-$mean)*$profile[$i];
                $scores[$note.' '.$mode]=$dot/$norm;
            }
        }
        arsort($scores,SORT_NUMERIC);
        $label=array_key_first($scores);
        $score=array_shift($scores);
        $margin=$score-max($scores);
        if ($score<.60 || $margin<.055) return [];
        return ['key'=>$label,'keyStrength'=>min(1,.65*$score+min(.35,1.4*$margin))];
    }

    private static function summarize(string $bytes): array
    {
        $raw=unpack('v*',substr($bytes,0,strlen($bytes)&~1));
        if (!$raw || count($raw)<self::WINDOW) return [];
        $pcm=[];$sum=$chunk=$previous=0.0;$onset=[];
        foreach ($raw as $i=>$s) {
            $v=($s>=32768?$s-65536:$s)/32768;
            $pcm[]=$v;$sum+=$v*$v;$chunk+=$v*$v;
            if ($i%120===0) {
                $energy=log1p(60*sqrt($chunk/120));
                $onset[]=max(0,$energy-$previous);
                $previous=$energy;$chunk=0;
            }
        }
        unset($raw);
        $rms=sqrt($sum/count($pcm));
        if ($rms<.00035) return [];
        $power=array_fill(1,intdiv(self::WINDOW,2),0.0);$chroma=array_fill(0,12,0.0);
        $bin=self::RATE/self::WINDOW;
        for ($offset=0,$len=count($pcm);$offset+self::WINDOW<=$len;$offset+=self::WINDOW) {
            $p=self::power($pcm,$offset);
            $sum=array_sum($p);
            if ($sum<.003) continue;
            foreach ($p as $i=>$v) $power[$i]+=$v;
            $tonal=[];$peakTotal=0;
            for ($i=6;$i<=120;$i++) {
                if ($p[$i]<$sum*.028 || $p[$i]<=$p[$i-1] || $p[$i]<$p[$i+1]) continue;
                $l=log(max(1e-14,$p[$i-1]));$m=log($p[$i]);$r=log(max(1e-14,$p[$i+1]));
                $curve=$l-2*$m+$r;
                $delta=$curve<0?max(-.5,min(.5,.5*($l-$r)/$curve)):0;
                $pitch=69+12*log(($i+$delta)*$bin/440,2);
                $nearest=(int)round($pitch);
                if (abs($pitch-$nearest)>.44) continue;
                $tonal[]=[$nearest%12,sqrt($p[$i])];$peakTotal+=$p[$i];
            }
            if ($peakTotal<$sum*.22 || count($tonal)<2) continue;
            $norm=array_sum(array_column($tonal,1));
            foreach ($tonal as [$pitch,$weight]) $chroma[$pitch]+=$weight/$norm;
        }
        $total=array_sum($power);
        if ($total<=0) return [];
        $mean=$second=$low=$mid=$high=$running=0;$rolloff=null;
        foreach ($power as $i=>$weight) {
            $freq=$i*$bin;$frac=$weight/$total;
            $mean+=$freq*$frac;$second+=$freq*$freq*$frac;$running+=$frac;
            if ($rolloff===null && $running>=.85) $rolloff=$freq;
            if ($freq<250) $low+=$frac; elseif ($freq<2000) $mid+=$frac; else $high+=$frac;
        }
        return ['rmsDbfs'=>20*log10($rms),'centroidHz'=>$mean,'bandwidthHz'=>sqrt(max(0,$second-$mean*$mean)),
            'rolloffHz'=>$rolloff ?? self::RATE/2,'low'=>$low,'mid'=>$mid,'high'=>$high]+self::tempo($onset)+self::key($chroma);
    }

    public static function analyze(array $segments): array
    {
        $rows=array_values(array_filter(array_map([self::class,'summarize'],$segments)));
        if (!$rows) return ['status'=>'unknown'];
        $out=['status'=>'analyzed'];
        foreach (['centroidHz','bandwidthHz','rolloffHz','low','mid','high'] as $key) {
            $out[$key]=round(max(0,array_sum(array_column($rows,$key))/count($rows)),5);
        }
        $linear=array_sum(array_map(static fn ($row)=>10**($row['rmsDbfs']/10),$rows))/count($segments);
        $out['rmsDbfs']=round(10*log10($linear),3);
        $bpms=array_column($rows,'bpm');$tempos=array_column($rows,'tempoStrength');
        if (count($bpms)===count($rows) && min($tempos)>=.45 && min($bpms)>=44 && max($bpms)<=210 && max($bpms)/min($bpms)<1.055) {
            $out['bpm']=round(array_sum($bpms)/count($bpms),1);
            $out['tempoStrength']=round(min($tempos),3);
            $out['rhythm']=$out['tempoStrength'];
        }
        $keys=array_column($rows,'key');$strength=array_column($rows,'keyStrength');
        if (count($keys)===count($rows) && count(array_unique($keys))===1 && min($strength)>=.45) {
            $out['key']=$keys[0];$out['keyStrength']=round(min($strength),3);
        }
        return $out;
    }
}
