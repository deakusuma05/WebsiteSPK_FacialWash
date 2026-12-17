<?php

use App\Models\AhpSession;
use App\Models\SawSession;
use App\Services\AhpService;
use App\Services\RankingService;
use App\Services\SawService;

chdir(dirname(__DIR__));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Read cached numeric cells directly, not the JSON validation benchmarks.
$z=new ZipArchive;$z->open(($argv[1]??glob('reference/*xlsx')[0]));$ss=[];foreach(simplexml_load_string($z->getFromName('xl/sharedStrings.xml'))->si as $s)$ss[]=(string)$s->t;function sheet($n){global $ss,$z;$r=[];foreach(simplexml_load_string($z->getFromName("xl/worksheets/sheet$n.xml"))->sheetData->row as $row){foreach($row->c as $c){if(!isset($c->v))continue;$r[(int)$row['r']][preg_replace('/\d/','',$c['r'])]=(string)$c['t']==='s'?$ss[(int)$c->v]:(string)$c->v;}}return $r;}
$source = ($argv[1]??glob('reference/*xlsx')[0]);
$result = ['sha256'=>hash_file('sha256',$source), 'sheet7'=>'not AIJ: legacy SAW', 'diff'=>[]];
function checkCell($key,$expected,$actual,$tol=1e-8) {
    global $result;
    if (!is_numeric($actual) || !is_numeric($expected) || abs($expected-$actual)>$tol) {
        $result['diff'][$key]=[$expected,$actual];
    }
}
$cols=range('B','F');
foreach(['N1'=>5,'N2'=>6] as $id=>$sheet){
    $book[$id]=sheet($sheet);
    foreach(range(0,4) as $i)foreach($cols as $j=>$col){
        $val=$book[$id][16+$i][$col];
        $parts=explode('/',$val);
        $mat[$id][$i][$j]=$parts[0]/($parts[1]??1);
        checkCell("$id.input.$i.$j",$mat[$id][$i][$j],$book[$id][23+$i][$col]);
    }
}
foreach($mat['N1'] as $i=>$row)foreach($row as $j=>$x)$mat['AIJ'][$i][$j]=sqrt($x*$mat['N2'][$i][$j]);
$x=[];
$sheet=sheet(3);
$products=collect(json_decode(file_get_contents('data/verified_baseline_dataset.json'),true)['products'])->keyBy('code');
foreach(range(4,33) as $r){
    $code=$sheet[$r]['B'];
    foreach(range('E','I') as $j=>$col){
        $c='C'.($j+1);
        $x[$code][$c]=(float)$sheet[$r][$col];
        checkCell("json.$code.$c",$x[$code][$c],$products[$code]['scores'][$c]??null);
    }
    if(trim($sheet[$r]['C'])!==trim($products[$code]['name']))$result['name_review'][]=$code;
}
if(count($x)!==30)throw new RuntimeException('Expected 30 distinct rows');
foreach($x as $code=>$row)foreach($row as $c=>$value){
    $col=array_column($x,$c);
    $norm[$code][$c]=$c==='C2'?min($col)/$value:$value/max($col);
}
$result['decision']=$x;
$result['normalized']=$norm;
foreach(['N1'=>['N1-ORIGINAL','N1-BASELINE',8],'N2'=>['N2-REVISED','N2-BASELINE',9],'AIJ'=>['AIJ-COMBINED-SIM','AIJ-COMBINED-SIM',null]] as $id=>[$ahp,$saw,$tab]){
    $m=$mat[$id];
    $weights=$normalized=$ws=$cv=$scores=$contributions=[];
    foreach($m as $i=>$row){
        foreach($row as $j=>$value)$normalized[$i][$j]=$value/array_sum(array_column($m,$j));
        $weights[$i]=array_sum($normalized[$i])/count($row);
    }
    foreach($m as $i=>$row){
        $ws[$i]=array_sum(array_map(fn($a,$b)=>$a*$b,$row,$weights));
        $cv[$i]=$ws[$i]/$weights[$i];
    }
    $lambda=array_sum($cv)/count($m);
    $ci=($lambda-count($m))/(count($m)-1);
    $ri=(float)$book['N1'][70]['F'];
    $cr=$ci/$ri;
    $calc=app(AhpService::class)->calculateMatrix($m);
    $a=AhpSession::where('session_code','AHP-'.$ahp)->firstOrFail();
    $session=SawSession::where('session_code','SAW-'.$saw)->firstOrFail();
    $eval=app(SawService::class)->evaluateDataset($session->datasetVersion,$a);
    $saved=$session->calculation_snapshot;
    $live=collect($eval['rankings'])->keyBy('code');
    $rows=$session->rankingResults->keyBy('product_code_snapshot');
    foreach(['lambda_max'=>$lambda,'ci'=>$ci,'ri'=>$ri,'cr'=>$cr] as $key=>$value){
        checkCell("$id.service.$key",$value,$calc[$key]);
        checkCell("$id.db.$key",$value,$a->$key);
    }
    if($tab){
        $excel=sheet($tab);
        foreach(['lambda'=>[63,'D'],'ci'=>[72,'B'],'cr'=>[73,'B']] as $k=>[$r,$col])checkCell("$id.xlsx.$k",$$k,$book[$id][$r][$col]);
    }
    foreach($weights as $i=>$w){
        $c='C'.($i+1);
        checkCell("$id.service.$c",$w,$calc['weights'][$i]);
        checkCell("$id.db.$c",$w,$saved['weights'][$c]);
        if($tab)checkCell("$id.xlsx.$c",$w,$book[$id][34+$i]['G']);
        foreach($norm as $code=>$row){
            $value=$contributions[$code][$c]=$w*$row[$c];
            $idx=(int)substr($code,1)-1;
            checkCell("$id.$code.$c.db",$x[$code][$c],$saved['decision_matrix'][$code][$c]);
            checkCell("$id.$code.$c.normal",$row[$c],$live[$code]['normalized'][$c]);
            checkCell("$id.$code.$c.service",$value,$live[$code]['contributions'][$c]);
            checkCell("$id.$code.$c.snapshot",$value,$saved['contribution_matrix'][$code][$c]);
            if($tab){
                checkCell("$id.$code.$c.xlsx",$value,$excel[57+$idx][$cols[$i]]);
                checkCell("$id.$code.$c.xlsxNorm",$row[$c],$excel[21+$idx][$cols[$i]]);
            }
        }
    }
    $scores=array_map('array_sum',$contributions);
    arsort($scores);
    $comparison=[];
    foreach($scores as $code=>$score){
        $rank=1+count(array_filter($scores,fn($s)=>$s>$score+1e-9));
        $r=56+(int)substr($code,1);
        $comparison[$code]=['score'=>$score,'rank'=>$rank,'excel'=>$tab?$excel[$r]['G']:null,'service'=>$live[$code]['preference_score'],'db'=>$rows[$code]->preference_score];
        if($tab){
            checkCell("$id.$code.xlsx",$score,$excel[$r]['G']);
            checkCell("$id.$code.rank.xlsx",$rank,$excel[$r]['H']);
        }
        checkCell("$id.$code.service",$score,$live[$code]['preference_score']);
        checkCell("$id.$code.rank.service",$rank,$live[$code]['rank_position']);
        checkCell("$id.$code.db",$score,$rows[$code]->preference_score);
        checkCell("$id.$code.rank.db",$rank,$rows[$code]->rank_position);
    }
    $result[$id]=compact('m','normalized','weights','ws','cv','lambda','ci','ri','cr','contributions','comparison');
    echo "$id CR $cr; ".array_key_first($scores)." / ".array_key_last($scores).PHP_EOL;
}
file_put_contents(($argv[2]??'docs/evidence/math.json'),json_encode($result,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT));
echo count($result['diff'])." mismatches\n";
exit($result['diff']?1:0);
