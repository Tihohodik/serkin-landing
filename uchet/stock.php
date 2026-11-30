<?php
// Serkin - склад партнёров (Монголия/Япония). Роли: partner (только склад), admin (всё + наценка).
// Данные: stockdb.php (JSON с охранной строкой), публичный список: stock.json (для лендинга).
session_start();
$GUARD = "<?php http_response_code(403); die('Forbidden'); ?>\n";
$STOCK_FILE = __DIR__ . '/stockdb.php';

function read_json($f){ if(!file_exists($f)) return null; $c=(string)file_get_contents($f); $p=strpos($c,"\n"); if($p!==false)$c=substr($c,$p+1); $d=json_decode($c,true); return is_array($d)?$d:null; }
function write_json($f,$d){ global $GUARD; return @file_put_contents($f, $GUARD.json_encode($d, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT), LOCK_EX)!==false; }
function out($a){ echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
function vkey($v){ return strtoupper(preg_replace('/[^A-Za-z0-9-]/','',(string)$v)); }
function str($v,$max=300){ return mb_substr(trim((string)$v),0,$max); }

$me = $_SESSION['user'] ?? null;
$role = $me['role'] ?? '';
$isAdmin = $role==='admin';
$allowed = in_array($role, ['admin','partner'], true);

function stock_load(){ global $STOCK_FILE; $d=read_json($STOCK_FILE)?:[]; $d+=['cars'=>[],'imports'=>[],'settings'=>['markup_pct'=>0,'markup_fix'=>0,'round'=>10000,'sold_days'=>30]]; return $d; }

function final_price($c,$s){
  if(!empty($c['price_override'])) return (int)$c['price_override'];
  $p=(int)($c['price']??0); if($p<=0) return 0;
  $pct=(float)($s['markup_pct']??0); $fix=(int)($s['markup_fix']??0);
  if($pct==0 && $fix==0) return $p;
  $v=$p*(1+$pct/100)+$fix; $r=max(1,(int)($s['round']??10000));
  return (int)(ceil($v/$r)*$r);
}
function pub_url($u){ $u=(string)$u; if(preg_match('#^https?://#i',$u)) return $u; return '/uchet/'.ltrim(preg_replace('#^/uchet/#','',$u),'/'); }
function mask_vin($v){ if(!preg_match('/^(.*?-)(\d{3})\d*$/',$v,$m)) return ''; return $m[1].$m[2].'***'; }
// размеры картинки (jpeg/png/webp через getimagesize, avif - из бокса ispe)
function img_dims($rel){
  $f=__DIR__.'/'.ltrim($rel,'/'); if(!is_file($f)) return [0,0];
  $g=@getimagesize($f); if($g && $g[0]) return [(int)$g[0],(int)$g[1]];
  $b=(string)@file_get_contents($f,false,null,0,4096); $p=strpos($b,'ispe');
  if($p!==false && strlen($b)>=$p+16){ $u=unpack('Nw/Nh',substr($b,$p+8,8)); return [(int)$u['w'],(int)$u['h']]; }
  return [0,0];
}
// отбор фото для сайта: 1-2 - все, больше - обложка + равномерно по набору (ракурсы), без мелких (превью, аукционный лист)
function select_photos($c,$n=4){
  $ph=array_values(array_filter((array)($c['photos']??[]),'is_string')); if(!$ph) return [];
  $cover=(string)($c['cover']??'');
  $big=array_values(array_filter($ph,function($u) use($cover){ if($u===$cover) return true; [$w,$h]=img_dims($u); return $w===0 || $w>=500; }));
  if($big) $ph=$big;
  if($cover!=='' && in_array($cover,$ph,true)){ $ph=array_values(array_filter($ph,fn($u)=>$u!==$cover)); array_unshift($ph,$cover); }
  if(count($ph)<=$n) return $ph;
  $out=[$ph[0]]; $rest=array_slice($ph,1); $k=$n-1; $m=count($rest);
  for($i=0;$i<$k;$i++){ $out[]=$rest[(int)floor($i*$m/$k)]; }
  return array_values(array_unique($out));
}
// вопросы по строке: если есть - строка от партнёра ждёт модерации
function car_issues($c){
  $i=[];
  if(trim(($c['brand']??'').($c['model']??''))==='') $i[]='no_model';
  $p=(int)($c['price']??0);
  if($p<=0) $i[]='no_price'; elseif($p<300000 || $p>20000000) $i[]='odd_price';
  $ym=(string)($c['ym']??''); if($ym==='' || strpos($ym,'?')!==false || !preg_match('/^(19|20)\d\d(-\d\d)?$/',$ym)) $i[]='ym_q';
  if((int)($c['km']??0)<=0) $i[]='no_km';
  $v=(string)$c['vin']; if(!preg_match('/^[A-Z0-9]{2,9}-\d{4,8}$/',$v)) $i[]='odd_vin';
  $code=strtoupper(trim((string)($c['code']??''))); $pre=strtoupper(explode('-',$v)[0]);
  if($code!=='' && $pre!=='' && strpos($pre,$code)!==0 && strpos($code,$pre)!==0) $i[]='code_mismatch';
  return $i;
}
function model_key($c){ return mb_strtolower(trim(($c['brand']??'').'|'.($c['model']??''))); }
// тип кузова для силуэта-заглушки (своя графика, без чужих прав)
function body_type($c){
  $m=mb_strtolower(($c['model']??'').' '.($c['grade']??''));
  $map=['kei'=>['hustler','wgn','n-box','n box','tanto','move','wagon r','spacia','dayz','mira','alto','taft','jimny','660'],
        'minivan'=>['noah','voxy','esquire','stepwgn','step wgn','freed','sienta','alphard','vellfire','serena','delica','odyssey','estima','wish','prius a','roomy','solio'],
        'suv'=>['harrier','land cruiser','prado','rav4','x-trail','xtrail','cx-5','cx-8','cx5','forester','outlander','eclipse','raize','xv','crosstrek','yaris cross','vezel','c-hr','chr','rush','fortuner'],
        'sedan'=>['camry','crown','corolla axio','mark x','legacy b4','accord','skyline','fuga','premio','allion','impreza g4'],
        'hatch'=>['passo','fit','yaris','vitz','aqua','note','march','impreza','swift','demio','mazda2','leaf','prius']];
  foreach($map as $t=>$keys) foreach($keys as $k) if(strpos($m,$k)!==false) return $t;
  return 'hatch';
}

function stock_save($d){
  global $STOCK_FILE;
  $s=$d['settings']; $pub=[]; $now=time(); $days=(int)($s['sold_days']??30);
  foreach($d['cars'] as $ci=>$c){
    if(!empty($c['hidden']) || ($c['status']??'')==='gone') continue;
    if(($c['mod']??'')==='pending' && empty($c['published_once'])) continue; // новая строка с вопросами - ждёт Евгения
    $d['cars'][$ci]['published_once']=true;
    if(!empty($s['only_photos']) && empty($c['photos'])) continue;
    if(($c['status']??'')==='sold'){ $t=strtotime((string)($c['sold_at']??'')); if(!$t || $now-$t>$days*86400) continue; }
    $ph=select_photos($c,max(1,(int)($s['pub_photos']??4)));
    $pub[]=['id'=>substr(md5($c['vin']),0,10),'brand'=>$c['brand']??'','model'=>$c['model']??'','grade'=>$c['grade']??'','ym'=>$c['ym']??'',
      'km'=>(int)($c['km']??0),'color'=>$c['color']??'','disp'=>$c['disp']??'','ps'=>$c['ps']??'','score'=>$c['score']??'',
      'price'=>final_price($c,$s),'status'=>$c['status']??'available','chassis'=>mask_vin($c['vin']),'photos'=>array_map('pub_url',$ph),
      'body'=>body_type($c)];
    // своего фото нет -> фото модели (Wikimedia, с автором и лицензией), если админ его выбрал
    $mi=$s['model_img'][model_key($c)]??null;
    if(!$ph && $mi && empty($s['no_model_img'])){ $n=count($pub)-1; $pub[$n]['model_photo']=['url'=>pub_url($mi['url']),'author'=>$mi['author']??'','license'=>$mi['license']??'','src'=>$mi['src']??'']; }
  }
  $ok=write_json($STOCK_FILE,$d);
  usort($pub,fn($a,$b)=>strcmp($a['status'],$b['status'])); // available раньше sold
  @file_put_contents(__DIR__.'/stock.json', json_encode(['cars'=>$pub,'updated'=>date('c')], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT), LOCK_EX);
  return $ok;
}

// --- безопасная загрузка по URL (без внутренних адресов) ---
function url_safe($url){
  $p=parse_url($url); if(!$p || !in_array(strtolower($p['scheme']??''),['http','https'],true) || empty($p['host'])) return false;
  $ips=@gethostbynamel($p['host']); if(!$ips) return false;
  foreach($ips as $ip){ if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)) return false; }
  return true;
}
function http_get($url,$max=15728640,$hops=0){
  if($hops>4 || !url_safe($url) || !function_exists('curl_init')) return [null,null];
  $ch=curl_init($url); $buf=''; $type=null;
  curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>false,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>25,CURLOPT_CONNECTTIMEOUT=>10,
    CURLOPT_USERAGENT=>'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130 Safari/537.36',
    CURLOPT_WRITEFUNCTION=>function($ch,$chunk) use(&$buf,$max){ $buf.=$chunk; return strlen($buf)>$max?0:strlen($chunk); }]);
  curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); $type=(string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE); $loc=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL); curl_close($ch);
  if($code>=300 && $code<400 && $loc!=='') return http_get($loc,$max,$hops+1);
  if($code!==200 || $buf==='') return [null,null];
  return [$buf,$type];
}
function img_ext($bin,$type){
  if(strncmp($bin,"\xFF\xD8",2)===0) return 'jpg';
  if(strncmp($bin,"\x89PNG",4)===0) return 'png';
  if(substr($bin,0,4)==='RIFF' && substr($bin,8,4)==='WEBP') return 'webp';
  if(substr($bin,4,8)==='ftypavif' || substr($bin,4,8)==='ftypavis') return 'avif';
  return null;
}
function save_img($bin){
  $ext=img_ext($bin,''); if(!$ext) return null;
  $dir=__DIR__.'/uploads'; if(!is_dir($dir)) @mkdir($dir,0755,true);
  // уменьшаем крупные jpeg/png/webp до 1600px
  if($ext!=='avif' && function_exists('imagecreatefromstring')){
    $im=@imagecreatefromstring($bin);
    if($im){ $w=imagesx($im); $h=imagesy($im); $mx=1600;
      if($w>$mx||$h>$mx){ $k=min($mx/$w,$mx/$h); $nw=(int)($w*$k); $nh=(int)($h*$k); $r=imagecreatetruecolor($nw,$nh); imagecopyresampled($r,$im,0,0,0,0,$nw,$nh,$w,$h); $im=$r; }
      $fn='stk_'.bin2hex(random_bytes(6)).'.jpg'; if(@imagejpeg($im,$dir.'/'.$fn,84)) return 'uploads/'.$fn;
    }
  }
  $fn='stk_'.bin2hex(random_bytes(6)).'.'.$ext;
  return @file_put_contents($dir.'/'.$fn,$bin)!==false ? 'uploads/'.$fn : null;
}
// ссылка -> список URL картинок (прямая картинка, страница лота tokidoki, og:image)
function images_from_link($url){
  [$bin,$type]=http_get($url); if($bin===null) return [];
  if(img_ext($bin,$type)) return [['bin'=>$bin]];
  $html=$bin; $res=[];
  if(preg_match('#tokidoki\.su/stat/.+/([0-9a-f-]{36})#i',$url,$m)){
    preg_match_all('#https://japan\.storage\.yandexcloud\.net/[^"\\\\ ]+?\.(?:avif|jpe?g|webp|png)#i',$html,$mm);
    foreach(array_unique($mm[0]) as $u){ if(strpos($u,$m[1])!==false) $res[]=['url'=>$u]; }
  }
  if(!$res && preg_match_all('#<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)#i',$html,$mm)){ foreach($mm[1] as $u) $res[]=['url'=>html_entity_decode($u)]; }
  return array_slice($res,0,16);
}

// ---------- API ----------
if (isset($_GET['action'])) {
  header('Content-Type: application/json; charset=utf-8');
  $a=$_GET['action']; $in=json_decode((string)file_get_contents('php://input'),true)?:[];
  $d=stock_load();
  $LEADS=__DIR__.'/leads.php';

  // ПУБЛИЧНО: заявка с лендинга на конкретное авто
  if($a==='lead'){
    if(!empty($in['website'])) out(['ok'=>true]); // ловушка для ботов
    $name=str($in['name']??'',80); $phone=str($in['phone']??'',60); $msg=str($in['comment']??'',1000); $id=str($in['car']??'',20);
    if($phone==='' || !preg_match('/\d{6,}/',preg_replace('/\D/','',$phone)) && !preg_match('/^@?[A-Za-z0-9_]{4,}$/',$phone)) out(['ok'=>false,'err'=>'phone']);
    if(empty($in['consent'])) out(['ok'=>false,'err'=>'consent']);
    $L=read_json($LEADS)?:['leads'=>[]]; $ip=$_SERVER['REMOTE_ADDR']??''; $now=time();
    $recent=array_filter($L['leads'],fn($x)=>($x['ip']??'')===$ip && $now-strtotime($x['at'])<3600);
    if(count($recent)>=5) out(['ok'=>false,'err'=>'rate']);
    $car=null; foreach($d['cars'] as $c){ if(substr(md5($c['vin']),0,10)===$id){ $car=$c; break; } }
    $carTxt=$car?trim(($car['brand']??'').' '.($car['model']??'').' '.substr((string)($car['ym']??''),0,4).', '.$car['vin'].', '.number_format(final_price($car,$d['settings']),0,'',' ').' ₽'):'(авто не найдено: '.$id.')';
    $lead=['at'=>date('c'),'name'=>$name,'phone'=>$phone,'comment'=>$msg,'car'=>$carTxt,'vin'=>$car['vin']??'','ip'=>$ip,'done'=>false];
    array_unshift($L['leads'],$lead); $L['leads']=array_slice($L['leads'],0,500);
    $ok=write_json($LEADS,$L);
    $to=(string)($d['settings']['lead_email']??'');
    if($ok && $to!==''){ $host=$_SERVER['HTTP_HOST']??'serkinauto.ru';
      @mail($to,'=?UTF-8?B?'.base64_encode('Заявка с сайта: '.$carTxt).'?=',"Авто: $carTxt\nИмя: $name\nКонтакт: $phone\nКомментарий: $msg\n\nВсе заявки: https://$host/uchet/stock.php",
        "From: noreply@$host\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit"); }
    out(['ok'=>$ok]);
  }

  if(!$allowed){ http_response_code(401); out(['ok'=>false,'err'=>'auth']); }

  if($a==='load'){
    $s=$d['settings'];
    foreach($d['cars'] as &$c){ $c['final']=final_price($c,$s); } unset($c);
    out(['ok'=>true,'cars'=>$d['cars'],'imports'=>array_slice($d['imports'],0,10),'settings'=>$isAdmin?$s:null,'admin'=>$isAdmin]);
  }

  // импорт таблицы: rows уже разобраны в браузере; dry=1 - только показать изменения.
  // Партнёр: строки без вопросов публикуются сразу, с вопросами - ждут модерации Евгения (mod=pending).
  // Админ (Евгений) грузит без модерации.
  if($a==='import'){
    $rows=(array)($in['rows']??[]); $dry=!empty($in['dry']); $missing=(string)($in['missing']??'hide');
    $byVin=[]; foreach($d['cars'] as $i=>$c) $byVin[$c['vin']]=$i;
    $diff=['new'=>[],'changed'=>[],'sold'=>[],'missing'=>[],'mod'=>[],'same'=>0,'bad'=>0]; $seen=[]; $now=date('c');
    $F=['code','brand','model','grade','color','ym','disp','ps','score','km','price','auction','lot','adate','link'];
    $partner=!$isAdmin;
    foreach($rows as $r){
      $v=vkey($r['vin']??''); if($v===''||strlen($v)<5){ $diff['bad']++; continue; }
      if(isset($seen[$v])) continue; $seen[$v]=1;
      $st=(($r['status']??'')==='sold')?'sold':'available';
      $urls=array_values(array_filter(array_map('trim',(array)($r['photo_urls']??[])),fn($u)=>(bool)filter_var($u,FILTER_VALIDATE_URL)&&preg_match('#^https?://#i',$u)));
      if(isset($r['link']) && $r['link']!=='' && !(filter_var($r['link'],FILTER_VALIDATE_URL)&&preg_match('#^https?://#i',$r['link']))) $r['link']='';
      if(!isset($byVin[$v])){
        $c=['vin'=>$v,'status'=>$st,'photos'=>[],'photo_urls'=>$urls,'added'=>$now,'updated'=>$now,'by'=>$me['login']];
        foreach($F as $k) if(isset($r[$k]) && $r[$k]!=='') $c[$k]=in_array($k,['km','price'])?(int)$r[$k]:str($r[$k],500);
        if($st==='sold') $c['sold_at']=$now;
        $iss=car_issues($c);
        $name=trim(($c['brand']??'').' '.($c['model']??''));
        if($partner && $iss){ $c['mod']='pending'; $c['issues']=$iss; $diff['mod'][]=['vin'=>$v,'name'=>$name,'issues'=>$iss]; }
        $diff['new'][]=['vin'=>$v,'name'=>$name,'price'=>$c['price']??0,'status'=>$st,'issues'=>$iss];
        if(!$dry){ $d['cars'][]=$c; $byVin[$v]=count($d['cars'])-1; }
        continue;
      }
      $i=$byVin[$v]; $c=$d['cars'][$i]; $ch=[]; $iss=[];
      foreach($F as $k){
        if(!isset($r[$k]) || $r[$k]==='') continue; // пустое в файле не стирает внесённое вручную
        $nv=in_array($k,['km','price'])?(int)$r[$k]:str($r[$k],500);
        if((string)($c[$k]??'')===(string)$nv) continue;
        if($k==='price' && $partner && (int)($c['price']??0)>0){
          $old=(int)$c['price'];
          if(abs($nv-$old)/$old>0.15){ // резкий скачок цены - до одобрения на сайте остаётся старая цена
            if((int)($c['price_pending']??0)!==$nv){ $c['price_pending']=$nv; $ch['price']=[$old,$nv]; }
            $iss[]='price_jump'; continue;
          }
        }
        $ch[$k]=[$c[$k]??'',$nv]; $c[$k]=$nv;
      }
      $old=$c['status']??'available';
      if($old!==$st){
        if($partner && $old==='sold' && $st==='available'){ // «продана» снова «в наличии» - только через Евгения
          if(($c['status_pending']??'')!=='available'){ $c['status_pending']='available'; $ch['status']=[$old,$st]; }
          $iss[]='unsold';
        } else { $ch['status']=[$old,$st]; $c['status']=$st; if($st==='sold') $c['sold_at']=$now; else unset($c['sold_at']); }
      }
      $newUrls=array_values(array_diff($urls,(array)($c['photo_urls']??[])));
      if($newUrls){ $ch['photo_urls']=['',implode(' ',$newUrls)]; $c['photo_urls']=array_values(array_merge((array)($c['photo_urls']??[]),$newUrls)); }
      if(!empty($c['price_pending'])) $iss[]='price_jump';
      if(!empty($c['status_pending'])) $iss[]='unsold';
      // ещё не опубликованная машина на модерации: перепроверяем, файл мог исправить вопросы
      if(($c['mod']??'')==='pending' && empty($c['published_once'])) $iss=array_merge($iss,car_issues($c));
      $iss=array_values(array_unique($iss));
      $name=trim(($c['brand']??'').' '.($c['model']??''));
      if($partner){
        if($iss){ if(($c['issues']??[])!==$iss || ($c['mod']??'')!=='pending'){ $c['mod']='pending'; $c['issues']=$iss; $ch['mod']=['','pending']; } $diff['mod'][]=['vin'=>$v,'name'=>$name,'issues'=>$iss]; }
        elseif(($c['mod']??'')==='pending'){ $c['mod']='ok'; $c['issues']=[]; $ch['mod']=['pending','ok']; }
      }
      if($ch){ $c['updated']=$now;
        if(isset($ch['status']) && ($c['status']??'')==='sold' && $old!=='sold') $diff['sold'][]=['vin'=>$v,'name'=>$name];
        else $diff['changed'][]=['vin'=>$v,'name'=>$name,'ch'=>$ch];
        if(!$dry) $d['cars'][$i]=$c;
      } else $diff['same']++;
    }
    foreach($d['cars'] as $i=>$c){
      if(isset($seen[$c['vin']]) || ($c['status']??'')!=='available') continue;
      $diff['missing'][]=['vin'=>$c['vin'],'name'=>trim(($c['brand']??'').' '.($c['model']??''))];
      if(!$dry && $missing!=='keep'){ $d['cars'][$i]['status']=$missing==='sold'?'sold':'gone'; $d['cars'][$i]['updated']=$now; if($missing==='sold') $d['cars'][$i]['sold_at']=$now; }
    }
    if($dry) out(['ok'=>true,'diff'=>$diff,'partner'=>$partner]);
    array_unshift($d['imports'],['at'=>$now,'by'=>$me['login'],'file'=>str($in['file']??'',120),'rows'=>count($seen),'new'=>count($diff['new']),'changed'=>count($diff['changed']),'sold'=>count($diff['sold']),'missing'=>count($diff['missing']),'mod'=>count($diff['mod'])]);
    $d['imports']=array_slice($d['imports'],0,50);
    out(['ok'=>stock_save($d),'diff'=>$diff]);
  }

  // ручная правка одной машины. Партнёр: аукцион, ссылки, фото, описание. Цена, пробег, год, статус, публикация - только админ.
  if($a==='update'){
    $v=vkey($in['vin']??''); $f=(array)($in['fields']??[]);
    foreach($d['cars'] as $i=>$c){ if($c['vin']!==$v) continue;
      $txt=$isAdmin?['auction','lot','adate','link','note','grade','color','ym']:['auction','lot','adate','link','note','grade','color'];
      foreach($txt as $k) if(array_key_exists($k,$f)) $c[$k]=str($f[$k],500);
      if($isAdmin) foreach(['price','km'] as $k) if(array_key_exists($k,$f)) $c[$k]=(int)$f[$k];
      if(array_key_exists('photo_urls',$f)) $c['photo_urls']=array_values(array_filter(array_map('trim',(array)$f['photo_urls']),fn($u)=>preg_match('#^https?://#i',$u)));
      if(array_key_exists('photos',$f)) $c['photos']=array_values(array_filter((array)$f['photos'],fn($u)=>is_string($u)&&preg_match('#^uploads/stk_[a-f0-9]+\.(jpg|png|webp|avif)$#',$u)));
      if(array_key_exists('cover',$f)) $c['cover']=in_array($f['cover'],$c['photos']??[],true)?$f['cover']:'';
      if($isAdmin){
        if(array_key_exists('status',$f) && in_array($f['status'],['available','sold','gone'],true)){ if($f['status']==='sold' && ($c['status']??'')!=='sold') $c['sold_at']=date('c'); $c['status']=$f['status']; }
        if(array_key_exists('hidden',$f)) $c['hidden']=!empty($f['hidden']);
        if(array_key_exists('price_override',$f)) $c['price_override']=(int)$f['price_override'];
      }
      $c['updated']=date('c'); $d['cars'][$i]=$c;
      out(['ok'=>stock_save($d),'car'=>$c+['final'=>final_price($c,$d['settings'])]]);
    }
    out(['ok'=>false,'err'=>'нет такого номера кузова']);
  }

  // модерация (только админ). approve - применить ожидающие значения и опубликовать; reject - отклонить.
  if($a==='approve' || $a==='reject'){
    if(!$isAdmin){ http_response_code(403); out(['ok'=>false,'err'=>'forbidden']); }
    $v=vkey($in['vin']??'');
    foreach($d['cars'] as $i=>$c){ if($c['vin']!==$v) continue;
      if($a==='approve'){
        if(!empty($c['price_pending'])) $c['price']=(int)$c['price_pending'];
        if(!empty($c['status_pending'])){ $c['status']=$c['status_pending']; unset($c['sold_at']); }
      } elseif(empty($c['published_once']) && empty($c['price_pending']) && empty($c['status_pending'])) $c['status']='gone'; // новую строку с вопросами не публикуем
      unset($c['price_pending'],$c['status_pending']); $c['mod']='ok'; $c['issues']=[]; $c['mod_by']=$me['login']; $c['mod_at']=date('c');
      $d['cars'][$i]=$c;
      out(['ok'=>stock_save($d),'car'=>$c+['final'=>final_price($c,$d['settings'])]]);
    }
    out(['ok'=>false,'err'=>'нет такого номера кузова']);
  }

  // фото файлом (браузер уже уменьшил до jpeg)
  if($a==='photo_up'){
    $v=vkey($in['vin']??''); $data=(string)($in['data']??'');
    if(!preg_match('#^data:image/(jpe?g|png|webp);base64,#i',$data)) out(['ok'=>false,'err'=>'not an image']);
    $bin=base64_decode(substr($data,strpos($data,',')+1)); if($bin===false || strlen($bin)>8*1024*1024) out(['ok'=>false,'err'=>'file too big']);
    foreach($d['cars'] as $i=>$c){ if($c['vin']!==$v) continue;
      $u=save_img($bin); if(!$u) out(['ok'=>false,'err'=>'write error']);
      $d['cars'][$i]['photos'][]=$u; if(empty($d['cars'][$i]['cover'])) $d['cars'][$i]['cover']=$u; $d['cars'][$i]['updated']=date('c');
      out(['ok'=>stock_save($d),'url'=>$u]);
    }
    out(['ok'=>false,'err'=>'нет такого номера кузова']);
  }

  // скачать фото по ссылкам машины (Auction link + Photo URLs)
  if($a==='fetch_photos'){
    @set_time_limit(170);
    $v=vkey($in['vin']??'');
    foreach($d['cars'] as $i=>$c){ if($c['vin']!==$v) continue;
      $links=array_values(array_unique(array_filter(array_merge([(string)($c['link']??'')],(array)($c['photo_urls']??[])),fn($u)=>preg_match('#^https?://#i',$u))));
      if(!$links) out(['ok'=>false,'err'=>'нет ссылок']);
      $got=0; $fail=[]; $done=(array)($c['fetched']??[]);
      foreach($links as $L){
        if(in_array($L,$done,true)) continue;
        $imgs=images_from_link($L); if(!$imgs){ $fail[]=$L; continue; }
        foreach($imgs as $im){
          $bin=$im['bin']??null; if($bin===null){ [$bin]=http_get($im['url']); } if(!$bin) continue;
          $u=save_img($bin); if($u){ $c['photos'][]=$u; $got++; }
          if(count($c['photos']??[])>=24) break 2;
        }
        $done[]=$L;
      }
      $c['fetched']=$done; if(empty($c['cover']) && !empty($c['photos'])) $c['cover']=$c['photos'][0];
      $c['updated']=date('c'); $d['cars'][$i]=$c;
      out(['ok'=>stock_save($d),'got'=>$got,'fail'=>$fail,'car'=>$c+['final'=>final_price($c,$d['settings'])]]);
    }
    out(['ok'=>false,'err'=>'нет такого номера кузова']);
  }

  if(!$isAdmin){ http_response_code(403); out(['ok'=>false,'err'=>'forbidden']); }

  if($a==='settings'){
    $s=$d['settings'];
    if(isset($in['lead_email'])) $s['lead_email']=filter_var(trim((string)$in['lead_email']),FILTER_VALIDATE_EMAIL)?:'';
    foreach(['markup_pct'=>'float','markup_fix'=>'int','round'=>'int','sold_days'=>'int','pub_photos'=>'int'] as $k=>$t) if(isset($in[$k])) $s[$k]=$t==='float'?(float)$in[$k]:(int)$in[$k];
    if(isset($in['only_photos'])) $s['only_photos']=!empty($in['only_photos']);
    if(isset($in['no_model_img'])) $s['no_model_img']=!empty($in['no_model_img']);
    $d['settings']=$s; out(['ok'=>stock_save($d),'settings'=>$s]);
  }
  // поиск фото модели на Wikimedia Commons (свободные лицензии), отдаём кандидатов с автором/лицензией
  if($a==='commons_search'){
    $q=str($in['q']??'',80); if($q==='') out(['ok'=>false,'err'=>'empty']);
    $url='https://commons.wikimedia.org/w/api.php?'.http_build_query(['action'=>'query','format'=>'json','generator'=>'search','gsrsearch'=>'filetype:bitmap '.$q,
      'gsrnamespace'=>6,'gsrlimit'=>12,'prop'=>'imageinfo','iiprop'=>'url|extmetadata','iiurlwidth'=>800]);
    [$bin]=http_get($url,4194304); $j=$bin?json_decode($bin,true):null;
    if(!$j) out(['ok'=>false,'err'=>'Wikimedia недоступна с сервера']);
    $res=[];
    foreach(($j['query']['pages']??[]) as $p){ $ii=$p['imageinfo'][0]??null; if(!$ii) continue; $m=$ii['extmetadata']??[];
      $lic=trim(strip_tags($m['LicenseShortName']['value']??'')); if($lic==='' || !preg_match('/^(CC|Public domain|PD|CC0)/i',$lic)) continue; // только свободные
      $res[]=['thumb'=>$ii['thumburl']??$ii['url'],'author'=>mb_substr(trim(strip_tags(html_entity_decode($m['Artist']['value']??''))),0,120),'license'=>$lic,'src'=>$ii['descriptionurl']??'','title'=>preg_replace('/^File:/','',$p['title']??'')]; }
    out(['ok'=>true,'items'=>$res]);
  }
  if($a==='model_img_set'){
    $key=mb_strtolower(str($in['key']??'',120)); if($key==='') out(['ok'=>false]);
    if(!empty($in['clear'])){ unset($d['settings']['model_img'][$key]); out(['ok'=>stock_save($d)]); }
    $thumb=(string)($in['thumb']??''); if(!preg_match('#^https://upload\.wikimedia\.org/#',$thumb)) out(['ok'=>false,'err'=>'только upload.wikimedia.org']);
    [$bin]=http_get($thumb); $u=$bin?save_img($bin):null; if(!$u) $u=$thumb; // не скачалось - ссылка напрямую
    $d['settings']['model_img'][$key]=['url'=>$u,'author'=>str($in['author']??'',120),'license'=>str($in['license']??'',40),'src'=>str($in['src']??'',300)];
    out(['ok'=>stock_save($d),'img'=>$d['settings']['model_img'][$key]]);
  }
  if($a==='leads'){ $L=read_json($LEADS)?:['leads'=>[]]; out(['ok'=>true,'leads'=>$L['leads']]); }
  if($a==='lead_done'){ $L=read_json($LEADS)?:['leads'=>[]]; $i=(int)($in['i']??-1); if(isset($L['leads'][$i])){ $L['leads'][$i]['done']=!empty($in['done']); write_json($LEADS,$L); } out(['ok'=>true]); }
  if($a==='delete'){
    $v=vkey($in['vin']??''); $d['cars']=array_values(array_filter($d['cars'],fn($c)=>$c['vin']!==$v));
    out(['ok'=>stock_save($d)]);
  }
  if($a==='republish'){ out(['ok'=>stock_save($d)]); }
  out(['ok'=>false,'err'=>'unknown action']);
}

if(!$allowed){ header('Location: ./'); exit; }
$meName=$me['name']??'';
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Serkin Auto · Stock</title>
<style>
:root{--bg:#F4ECE0;--card:#FFFCF6;--ink:#2B2420;--muted:#6E6157;--faint:#9C8C7C;--line:#E6DAC8;--accent:#D0612C;--good:#2f8f57;--bad:#c0432c;--warn:#b06a1a;--sans:"Segoe UI",system-ui,-apple-system,Arial,sans-serif}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:var(--sans);font-size:15px}
.wrap{width:min(1200px,96vw);margin:0 auto;padding:22px 0 80px}
.top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap}
.brand{font-weight:800}.brand span{color:var(--accent)}
button{font-family:inherit;cursor:pointer;border:0;border-radius:10px;padding:9px 15px;font-weight:650;font-size:14px}
.btn{background:var(--accent);color:#fff}.btn:disabled{opacity:.5;cursor:default}
.btn-ghost{background:transparent;border:1px solid var(--line);color:var(--ink)}
.btn-sm{padding:5px 10px;font-size:12.5px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px 18px;margin-bottom:14px}
.card h3{margin:0 0 10px;font-size:16px}
.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
table{width:100%;border-collapse:collapse;font-size:13.5px}
th,td{text-align:left;padding:8px 7px;border-bottom:1px solid var(--line);vertical-align:middle}
th{font-size:11px;letter-spacing:.05em;text-transform:uppercase;color:var(--faint);font-weight:700;white-space:nowrap}
td.num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.tbl-wrap{overflow-x:auto}
input,select,textarea{font-family:inherit;font-size:14px;padding:8px 10px;border:1px solid var(--line);border-radius:9px;background:var(--card);color:var(--ink);width:100%}
textarea{min-height:70px;resize:vertical}
label{font-size:12px;color:var(--muted);display:block;margin-bottom:4px}
.frm{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
.muted{color:var(--muted)}.small{font-size:12.5px}
.badge{font-size:11px;font-weight:700;padding:2px 8px;border-radius:12px;white-space:nowrap;display:inline-block}
.b-av{background:#e3f2e8;color:var(--good)}.b-sold{background:#f6e0db;color:var(--bad)}.b-gone{background:var(--line);color:var(--muted)}
.b-new{background:#e3f2e8;color:var(--good)}.b-ch{background:#fdeede;color:var(--warn)}
.thumb{height:34px;width:50px;object-fit:cover;border-radius:5px;vertical-align:middle;background:var(--line)}
.drop{border:2px dashed var(--line);border-radius:12px;padding:18px;text-align:center;color:var(--muted)}
.drop.over{border-color:var(--accent);background:#fbf3e7}
.modal{position:fixed;inset:0;background:rgba(30,20,12,.5);z-index:50;display:none;place-items:center;padding:14px}
.modal .card{width:min(760px,96vw);max-height:92vh;overflow:auto;margin:0}
.ph{position:relative;display:inline-block;margin:4px 10px 10px 0}
.ph img{height:64px;width:88px;object-fit:cover;border-radius:6px;display:block;border:2px solid var(--line)}
.ph.cover img{border-color:var(--accent)}
.ph .x{position:absolute;top:-7px;right:-7px;background:var(--bad);color:#fff;border-radius:50%;width:19px;height:19px;font-size:11px;padding:0}
.ph .st{position:absolute;bottom:-8px;left:50%;transform:translateX(-50%);font-size:10px;padding:2px 6px;border-radius:8px;background:var(--card);border:1px solid var(--line);color:var(--muted)}
.hide{display:none}
.stats{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:10px 14px;min-width:120px}
.stat b{display:block;font-size:22px}.stat span{font-size:12px;color:var(--muted)}
@media(max-width:760px){.frm{grid-template-columns:1fr 1fr}}
</style></head><body>
<div class="wrap">
  <div class="top">
    <div class="brand">Serkin Auto · <span data-i="title">Stock</span></div>
    <div class="row">
      <select id="lang" style="width:auto" onchange="setLang(this.value)"><option value="en">EN</option><option value="ru">RU</option><option value="zh">中文</option><option value="mn">MN</option></select>
      <?php if($isAdmin): ?><a class="btn-ghost btn-sm" style="text-decoration:none;border-radius:10px;padding:6px 12px" href="./">← Учёт</a><?php endif; ?>
      <a class="btn-ghost btn-sm" style="text-decoration:none;border-radius:10px;padding:6px 12px" id="guideLink" href="guide.html" target="_blank" rel="noopener">? Guide</a>
      <span class="muted small"><?=htmlspecialchars($meName)?></span>
      <button class="btn-ghost btn-sm" onclick="logout()" data-i="logout">Sign out</button>
    </div>
  </div>

  <div class="stats" id="stats"></div>
  <?php if($isAdmin): ?>
  <div class="card" id="modq" style="display:none;border-color:#e8b98f">
    <h3>⏳ На модерации — строки партнёров с вопросами</h3>
    <p class="muted small" style="margin-top:0">Пока не одобрите, новые машины не видны на сайте, а у опубликованных остаётся старая цена/статус. «Отклонить» у новой машины — она не публикуется; у опубликованной — отменяет изменение.</p>
    <div class="tbl-wrap"><table><thead><tr><th>Авто</th><th>Вопрос</th><th class="num">Цена партнёра ₽</th><th></th></tr></thead><tbody></tbody></table></div>
  </div>
  <?php endif; ?>

  <div class="card">
    <h3 data-i="h_upload">1. Upload stock file (Excel)</h3>
    <div class="drop" id="dropx"><span data-i="drop_xlsx">Drop the .xlsx file here or</span> <button class="btn btn-sm" onclick="document.getElementById('fx').click()" data-i="choose">Choose file</button>
      <input type="file" id="fx" accept=".xlsx,.xls,.csv" class="hide" onchange="readXlsx(this.files[0]);this.value=''"></div>
    <p class="muted small" data-i="xlsx_hint">Columns are recognised by header names. Required: chassis number (VIN). Optional: Status (SOLD), Auction / source, Lot No, Auction date, Auction link, Photos (links).</p>
    <div id="preview" class="hide"></div>
  </div>

  <div class="card">
    <h3 data-i="h_photos">2. Upload photos</h3>
    <div class="drop" id="dropp"><span data-i="drop_ph">Drop photos here — file name must contain the chassis number, e.g. ZSU60-0084561_1.jpg —</span> <button class="btn btn-sm" onclick="document.getElementById('fp').click()" data-i="choose">Choose file</button>
      <input type="file" id="fp" accept="image/*" multiple class="hide" onchange="bulkPhotos(this.files);this.value=''"></div>
    <div id="phlog" class="small muted" style="margin-top:8px"></div>
  </div>

  <?php if($isAdmin): ?>
  <div class="card">
    <h3>Наценка для сайта (видит только админ)</h3>
    <div class="frm" style="grid-template-columns:repeat(4,1fr) auto;align-items:end">
      <div><label>Наценка, %</label><input id="s_pct" type="number" step="0.1"></div>
      <div><label>Плюс фикс, ₽</label><input id="s_fix" type="number" step="1000"></div>
      <div><label>Округлять до, ₽</label><input id="s_round" type="number" step="1000"></div>
      <div><label>Проданные на сайте, дней</label><input id="s_days" type="number"></div>
      <div><button class="btn" onclick="saveSettings()">Сохранить</button></div>
    </div>
    <div class="frm" style="grid-template-columns:2fr 1fr 2fr;margin-top:10px">
      <div><label>E-mail для заявок с сайта</label><input id="s_email" type="email" placeholder="почта Евгения"></div>
      <div><label>Фото на сайте, шт.</label><input id="s_pubph" type="number" min="1" max="12"></div>
      <div></div>
    </div>
    <label style="display:flex;gap:8px;align-items:center;color:var(--ink);font-size:14px;margin-top:10px"><input type="checkbox" id="s_onlyph" style="width:auto"> Показывать на сайте только авто со своими фото</label>
    <label style="display:flex;gap:8px;align-items:center;color:var(--ink);font-size:14px;margin-top:6px"><input type="checkbox" id="s_nomi" style="width:auto"> Не использовать фото моделей (у авто без фото — только силуэт)</label>
  </div>
  <div class="card">
    <h3>Заявки с сайта</h3>
    <div class="tbl-wrap"><table><thead><tr><th>Когда</th><th>Авто</th><th>Имя</th><th>Контакт</th><th>Комментарий</th><th>Обработана</th></tr></thead><tbody id="ld_tb"></tbody></table></div>
  </div>
  <div class="card">
    <h3>Фото моделей для авто без своих фото</h3>
    <p class="muted small" style="margin-top:0">Пока партнёр не прислал фото, на сайте показывается фото <b>модели</b> с Wikimedia Commons (свободная лицензия, с подписью автора и пометкой «фото модели, не этого авто»). Если не выбрано — рисуется силуэт кузова.</p>
    <div class="tbl-wrap"><table><thead><tr><th></th><th>Модель</th><th class="num">Авто</th><th class="num">Без фото</th><th>Фото модели</th><th></th></tr></thead><tbody id="mi_tb"></tbody></table></div>
    <p class="muted small" style="margin-bottom:0">Цена на сайте = цена партнёра × (1 + %) + фикс, округление вверх. Можно задать свою цену у конкретного авто (✎). Партнёр наценку не видит.</p>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="row" style="justify-content:space-between;margin-bottom:8px">
      <h3 style="margin:0" data-i="h_stock">3. Stock</h3>
      <div class="row">
        <button class="btn-ghost btn-sm" id="fetchAll" onclick="fetchAll()" data-i="fetch_all">⤓ Photos from links (all)</button>
        <input id="q" style="width:220px" oninput="render()" data-ph="search" placeholder="Search…">
        <select id="fst" style="width:auto" onchange="render()"><option value="" data-i="f_all">All</option><option value="available" data-i="st_available">Available</option><option value="sold" data-i="st_sold">Sold</option><option value="gone" data-i="st_gone">Removed</option><option value="nophoto" data-i="f_nophoto">No photos</option><option value="mod" data-i="f_mod">Pending review</option></select>
      </div>
    </div>
    <div class="tbl-wrap"><table><thead><tr>
      <th></th><th data-i="c_car">Car</th><th data-i="c_vin">Chassis No</th><th data-i="c_year">Year</th><th class="num" data-i="c_km">km</th><th data-i="c_score">Score</th><th class="num" data-i="c_price">Price ₽</th><?php if($isAdmin): ?><th class="num">На сайте ₽</th><?php endif; ?><th data-i="c_status">Status</th><th data-i="c_src">Auction</th><th></th>
    </tr></thead><tbody id="tb"></tbody></table></div>
  </div>
  <div class="card small muted" id="imports"></div>
</div>

<div class="modal" id="md"><div class="card">
  <div class="row" style="justify-content:space-between;margin-bottom:10px"><b id="md_t"></b><button class="btn-ghost btn-sm" onclick="closeMd()">✕</button></div>
  <div id="m_iss" class="small" style="display:none;background:#fdeede;border-radius:9px;padding:9px 12px;margin-bottom:10px;color:var(--ink)"></div>
  <p id="m_ro" class="small muted" style="margin:0 0 8px" data-i="ro_note">Price, mileage, year and status come only from the Excel file.</p>
  <div class="frm">
    <div><label data-i="c_status">Status</label><select id="m_status"><option value="available" data-i="st_available">Available</option><option value="sold" data-i="st_sold">Sold</option><option value="gone" data-i="st_gone">Removed</option></select></div>
    <div><label data-i="c_price">Price ₽</label><input id="m_price" type="number"></div>
    <div><label data-i="c_km">km</label><input id="m_km" type="number"></div>
    <div><label data-i="c_year">Year</label><input id="m_ym" placeholder="2023-06"></div>
    <div><label data-i="f_auction">Auction / source</label><input id="m_auction" placeholder="USS Tokyo"></div>
    <div><label data-i="f_lot">Lot No</label><input id="m_lot"></div>
    <div><label data-i="f_adate">Auction date</label><input id="m_adate" placeholder="2026-10-15"></div>
    <div><label data-i="f_color">Color</label><input id="m_color"></div>
    <div style="grid-column:span 4"><label data-i="f_link">Auction link (lot page or auction sheet)</label><input id="m_link" placeholder="https://..."></div>
    <div style="grid-column:span 4"><label data-i="f_urls">Photo links (one per line)</label><textarea id="m_urls"></textarea></div>
    <?php if($isAdmin): ?>
    <div><label>Своя цена на сайте, ₽</label><input id="m_override" type="number" placeholder="0 = по наценке"></div>
    <div style="grid-column:span 2"><label>&nbsp;</label><label style="display:flex;gap:8px;align-items:center;color:var(--ink);font-size:14px"><input type="checkbox" id="m_hidden" style="width:auto"> Скрыть с сайта</label></div>
    <?php endif; ?>
  </div>
  <div style="margin-top:14px"><label data-i="f_photos">Photos (★ = main photo)</label><div id="m_ph"></div>
    <div class="row" style="margin-top:6px">
      <button class="btn-ghost btn-sm" onclick="document.getElementById('m_file').click()" data-i="add_ph">+ Add photos</button>
      <input type="file" id="m_file" accept="image/*" multiple class="hide" onchange="carPhotos(this.files);this.value=''">
      <button class="btn-ghost btn-sm" id="m_fetch" onclick="fetchPhotos()" data-i="fetch">⤓ Download photos from links</button>
      <span class="small muted" id="m_hint"></span>
    </div>
  </div>
  <div class="row" style="margin-top:16px;justify-content:space-between">
    <div><?php if($isAdmin): ?><button class="btn-ghost btn-sm" style="color:var(--bad)" onclick="delCar()">Удалить авто</button><?php endif; ?></div>
    <button class="btn" onclick="saveMd()" data-i="save">Save</button>
  </div>
</div></div>

<?php if($isAdmin): ?>
<div class="modal" id="cm"><div class="card">
  <div class="row" style="justify-content:space-between;margin-bottom:10px"><b>Wikimedia Commons</b><button class="btn-ghost btn-sm" onclick="document.getElementById('cm').style.display='none'">✕</button></div>
  <div class="row"><input id="cm_q" style="flex:1" onkeydown="if(event.key==='Enter')cmSearch()"><button class="btn btn-sm" onclick="cmSearch()">Найти</button></div>
  <p class="muted small">Только свободные лицензии (CC / Public domain). Выбирайте фото именно этого поколения модели.</p>
  <div id="cm_res" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px"></div>
</div></div>
<?php endif; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
const IS_ADMIN=<?=$isAdmin?'true':'false'?>;
let CARS=[], CUR=null, PENDING=null;
const T={
 en:{title:'Stock',logout:'Sign out',h_upload:'1. Upload stock file (Excel)',drop_xlsx:'Drop the .xlsx file here or',choose:'Choose file',xlsx_hint:'Columns are recognised by header names. Required: chassis number (VIN). Optional: Status (SOLD), Auction / source, Lot No, Auction date, Auction link, Photos (links). Empty cells do not erase data entered manually.',h_photos:'2. Upload photos',drop_ph:'Drop photos here — the file name must contain the chassis number, e.g. ZSU60-0084561_1.jpg —',h_stock:'3. Stock',search:'Search…',f_all:'All',st_available:'Available',st_sold:'Sold',st_gone:'Removed',f_nophoto:'No photos',c_car:'Car',c_vin:'Chassis No',c_year:'Year',c_km:'km',c_score:'Score',c_price:'Price ₽',c_status:'Status',c_src:'Auction',f_auction:'Auction / source',f_lot:'Lot No',f_adate:'Auction date',f_color:'Color',f_link:'Auction link (lot page or auction sheet)',f_urls:'Photo links (one per line)',f_photos:'Photos (★ = main photo)',add_ph:'+ Add photos',fetch:'⤓ Download photos from links',fetch_all:'⤓ Photos from links (all)',save:'Save',
  s_total:'Cars',s_av:'Available',s_sold:'Sold',s_noph:'Without photos',pv_title:'Check changes before applying',pv_new:'New',pv_changed:'Changed',pv_sold:'Became sold',pv_missing:'Not in the file any more',pv_same:'Unchanged',pv_bad:'Rows without chassis No (skipped)',pv_missing_act:'Cars missing from the file:',m_hide:'remove from site',m_sold:'mark as sold',m_keep:'keep as is',apply:'Apply',cancel:'Cancel',applied:'Applied ✓',no_vin_col:'Chassis number (VIN) column not found. Check the header row.',ph_nomatch:'No car with this chassis No:',ph_ok:'uploaded',uploading:'Uploading…',fetching:'Downloading…',got:'downloaded',failed:'failed links',imports:'Recent uploads',saved:'Saved ✓',mod:'Pending review',f_mod:'Pending review',pv_mod:'Will wait for review by Evgeny (not on the site yet)',pv_auto:'Rows without questions are published on the site immediately.',mod_note:'Rows with questions are checked by Evgeny before publishing.',ro_note:'Price, mileage, year and status come only from the Excel file.',iss_no_model:'no make/model',iss_no_price:'no price',iss_odd_price:'unusual price',iss_ym_q:'year/month unclear',iss_no_km:'no mileage',iss_odd_vin:'unusual chassis No',iss_code_mismatch:'model code does not match chassis No',iss_price_jump:'price changed by more than 15%',iss_unsold:'sold car marked available again',file:'File'},
 ru:{title:'Склад',logout:'Выйти',h_upload:'1. Загрузка таблицы (Excel)',drop_xlsx:'Перетащите .xlsx сюда или',choose:'Выбрать файл',xlsx_hint:'Колонки узнаются по заголовкам. Обязательно: номер кузова (VIN). По желанию: Status (SOLD), аукцион/источник, номер лота, дата торгов, ссылка на аукцион, фото (ссылки). Пустые ячейки не стирают внесённое вручную.',h_photos:'2. Загрузка фото',drop_ph:'Перетащите фото — в имени файла должен быть номер кузова, напр. ZSU60-0084561_1.jpg —',h_stock:'3. Склад',search:'Поиск…',f_all:'Все',st_available:'В наличии',st_sold:'Продано',st_gone:'Снято',f_nophoto:'Без фото',c_car:'Авто',c_vin:'Номер кузова',c_year:'Год',c_km:'км',c_score:'Оценка',c_price:'Цена ₽',c_status:'Статус',c_src:'Аукцион',f_auction:'Аукцион / источник',f_lot:'Номер лота',f_adate:'Дата торгов',f_color:'Цвет',f_link:'Ссылка на аукцион (лот или аукционный лист)',f_urls:'Ссылки на фото (по одной в строке)',f_photos:'Фото (★ = главное)',add_ph:'+ Добавить фото',fetch:'⤓ Скачать фото по ссылкам',fetch_all:'⤓ Фото по ссылкам (все)',save:'Сохранить',
  s_total:'Машин',s_av:'В наличии',s_sold:'Продано',s_noph:'Без фото',pv_title:'Проверьте изменения перед применением',pv_new:'Новые',pv_changed:'Изменились',pv_sold:'Стали проданными',pv_missing:'Пропали из файла',pv_same:'Без изменений',pv_bad:'Строки без номера кузова (пропущены)',pv_missing_act:'Машины, которых нет в файле:',m_hide:'снять с сайта',m_sold:'отметить проданными',m_keep:'оставить как есть',apply:'Применить',cancel:'Отмена',applied:'Применено ✓',no_vin_col:'Не нашёл колонку с номером кузова (VIN). Проверьте строку заголовков.',ph_nomatch:'Нет авто с таким номером кузова:',ph_ok:'загружено',uploading:'Загрузка…',fetching:'Скачиваю…',got:'скачано',failed:'не открылись ссылки',imports:'Последние загрузки',saved:'Сохранено ✓',mod:'На проверке',f_mod:'На проверке',pv_mod:'Ждут проверки Евгения (на сайте пока не появятся)',pv_auto:'Строки без вопросов сразу публикуются на сайте.',mod_note:'Строки с вопросами Евгений проверяет перед публикацией.',ro_note:'Цена, пробег, год и статус берутся только из Excel-файла.',iss_no_model:'нет марки/модели',iss_no_price:'нет цены',iss_odd_price:'необычная цена',iss_ym_q:'год/месяц под вопросом',iss_no_km:'нет пробега',iss_odd_vin:'странный номер кузова',iss_code_mismatch:'код модели не совпадает с номером кузова',iss_price_jump:'цена изменилась больше чем на 15%',iss_unsold:'проданная машина снова «в наличии»',file:'Файл'},
 zh:{title:'库存',logout:'退出',h_upload:'1. 上传库存表 (Excel)',drop_xlsx:'把 .xlsx 文件拖到这里，或',choose:'选择文件',xlsx_hint:'按表头识别列。必填：车架号 (VIN)。可选：Status (SOLD)、拍卖/来源、拍卖编号、拍卖日期、拍卖链接、照片链接。空单元格不会清除手动填写的数据。',h_photos:'2. 上传照片',drop_ph:'把照片拖到这里 —— 文件名必须包含车架号，例如 ZSU60-0084561_1.jpg ——',h_stock:'3. 库存',search:'搜索…',f_all:'全部',st_available:'在售',st_sold:'已售',st_gone:'已下架',f_nophoto:'无照片',c_car:'车辆',c_vin:'车架号',c_year:'年份',c_km:'公里',c_score:'评分',c_price:'价格 ₽',c_status:'状态',c_src:'拍卖',f_auction:'拍卖 / 来源',f_lot:'拍卖编号',f_adate:'拍卖日期',f_color:'颜色',f_link:'拍卖链接（拍卖页面或评估表）',f_urls:'照片链接（每行一个）',f_photos:'照片（★ = 主图）',add_ph:'+ 添加照片',fetch:'⤓ 从链接下载照片',fetch_all:'⤓ 从链接下载全部照片',save:'保存',
  s_total:'车辆',s_av:'在售',s_sold:'已售',s_noph:'无照片',pv_title:'应用前请检查变更',pv_new:'新增',pv_changed:'有变更',pv_sold:'变为已售',pv_missing:'文件中已没有',pv_same:'无变化',pv_bad:'没有车架号的行（已跳过）',pv_missing_act:'文件中没有的车辆：',m_hide:'从网站下架',m_sold:'标记为已售',m_keep:'保持不变',apply:'应用',cancel:'取消',applied:'已应用 ✓',no_vin_col:'未找到车架号 (VIN) 列，请检查表头。',ph_nomatch:'没有该车架号的车辆：',ph_ok:'已上传',uploading:'上传中…',fetching:'下载中…',got:'已下载',failed:'无法打开的链接',imports:'最近上传',saved:'已保存 ✓',mod:'待审核',f_mod:'待审核',pv_mod:'等待 Evgeny 审核（暂不在网站上显示）',pv_auto:'没有问题的行会立即发布到网站。',mod_note:'有问题的行由 Evgeny 审核后发布。',ro_note:'价格、里程、年份和状态只能通过 Excel 文件更新。',iss_no_model:'缺少品牌/车型',iss_no_price:'缺少价格',iss_odd_price:'价格异常',iss_ym_q:'年月不明确',iss_no_km:'缺少里程',iss_odd_vin:'车架号格式异常',iss_code_mismatch:'型号代码与车架号不符',iss_price_jump:'价格变动超过15%',iss_unsold:'已售车辆又标为在售',file:'文件'},
 mn:{title:'Агуулах',logout:'Гарах',h_upload:'1. Агуулахын хүснэгт оруулах (Excel)',drop_xlsx:'.xlsx файлаа энд чирж оруулна уу, эсвэл',choose:'Файл сонгох',xlsx_hint:'Баганыг толгойн нэрээр нь танина. Заавал: арлын дугаар (VIN). Нэмэлтээр: Status (SOLD), дуудлага худалдаа / эх сурвалж, лотын дугаар, худалдааны огноо, холбоос, зургийн холбоос. Хоосон нүд гараар оруулсан мэдээллийг устгахгүй.',h_photos:'2. Зураг оруулах',drop_ph:'Зургаа энд чирнэ үү — файлын нэрэнд арлын дугаар байх ёстой, жишээ нь ZSU60-0084561_1.jpg —',h_stock:'3. Агуулах',search:'Хайх…',f_all:'Бүгд',st_available:'Бэлэн байгаа',st_sold:'Зарагдсан',st_gone:'Хасагдсан',f_nophoto:'Зураггүй',c_car:'Машин',c_vin:'Арлын дугаар',c_year:'Он',c_km:'км',c_score:'Үнэлгээ',c_price:'Үнэ ₽',c_status:'Төлөв',c_src:'Дуудлага худалдаа',f_auction:'Дуудлага худалдаа / эх сурвалж',f_lot:'Лотын дугаар',f_adate:'Худалдааны огноо',f_color:'Өнгө',f_link:'Дуудлага худалдааны холбоос (лотын хуудас эсвэл үнэлгээний хуудас)',f_urls:'Зургийн холбоос (мөр бүрт нэг)',f_photos:'Зураг (★ = үндсэн зураг)',add_ph:'+ Зураг нэмэх',fetch:'⤓ Холбоосоос зураг татах',fetch_all:'⤓ Бүх холбоосоос зураг татах',save:'Хадгалах',
  s_total:'Машин',s_av:'Бэлэн',s_sold:'Зарагдсан',s_noph:'Зураггүй',pv_title:'Хэрэглэхээс өмнө өөрчлөлтийг шалгана уу',pv_new:'Шинэ',pv_changed:'Өөрчлөгдсөн',pv_sold:'Зарагдсан болсон',pv_missing:'Файлд байхгүй болсон',pv_same:'Өөрчлөлтгүй',pv_bad:'Арлын дугааргүй мөр (алгассан)',pv_missing_act:'Файлд байхгүй машинууд:',m_hide:'сайтаас хасах',m_sold:'зарагдсан гэж тэмдэглэх',m_keep:'хэвээр үлдээх',apply:'Хэрэглэх',cancel:'Цуцлах',applied:'Хэрэглэлээ ✓',no_vin_col:'Арлын дугаарын (VIN) багана олдсонгүй. Толгой мөрийг шалгана уу.',ph_nomatch:'Ийм арлын дугаартай машин алга:',ph_ok:'оруулсан',uploading:'Оруулж байна…',fetching:'Татаж байна…',got:'татсан',failed:'нээгдээгүй холбоос',imports:'Сүүлийн оруулалтууд',saved:'Хадгаллаа ✓',mod:'Шалгагдаж байна',f_mod:'Шалгагдаж байна',pv_mod:'Евгений шалгахыг хүлээнэ (сайтад одоохондоо гарахгүй)',pv_auto:'Асуудалгүй мөрүүд сайтад шууд нийтлэгдэнэ.',mod_note:'Асуудалтай мөрүүдийг Евгений нийтлэхээс өмнө шалгана.',ro_note:'Үнэ, гүйлт, он, төлөвийг зөвхөн Excel файлаас авна.',iss_no_model:'марк/загвар алга',iss_no_price:'үнэ алга',iss_odd_price:'үнэ хэвийн бус',iss_ym_q:'он/сар тодорхойгүй',iss_no_km:'гүйлт алга',iss_odd_vin:'арлын дугаар хэвийн бус',iss_code_mismatch:'загварын код арлын дугаартай таарахгүй',iss_price_jump:'үнэ 15%-иас илүү өөрчлөгдсөн',iss_unsold:'зарагдсан машин дахин «бэлэн» болсон',file:'Файл'}
};
let L=(()=>{try{const s=localStorage.getItem('stk_lang');if(s)return s;}catch(e){}const n=(navigator.language||'en').slice(0,2);return T[n]?n:'en';})();
const t=k=>(T[L]&&T[L][k])||T.en[k]||k;
function setLang(l){L=l;try{localStorage.setItem('stk_lang',l);}catch(e){}applyLang();render();}
function applyLang(){document.getElementById('lang').value=L;const gl=document.getElementById('guideLink');if(gl)gl.href='guide.html#'+(['ru','mn'].includes(L)?L:'en');document.querySelectorAll('[data-i]').forEach(e=>{e.textContent=t(e.dataset.i);});document.querySelectorAll('[data-ph]').forEach(e=>{e.placeholder=t(e.dataset.ph);});}
const esc=s=>String(s??'').replace(/[&<>"]/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[m]));
const fmt=n=>(+n?(+n).toLocaleString('ru-RU'):'—');
async function api(a,b){const r=await fetch('?action='+a,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(b||{})});if(r.status===401){location.href='./';return{ok:false};}return r.json();}
async function logout(){await fetch('./?action=logout',{method:'POST',body:'{}'});location.href='./';}
const img=u=>/^https?:/i.test(u)?u:u;

async function load(){const r=await api('load');if(!r.ok)return;CARS=r.cars||[];if(IS_ADMIN&&r.settings){const s=r.settings;s_pct.value=s.markup_pct||0;s_fix.value=s.markup_fix||0;s_round.value=s.round||10000;s_days.value=s.sold_days||30;s_onlyph.checked=!!s.only_photos;s_nomi.checked=!!s.no_model_img;s_email.value=s.lead_email||'';s_pubph.value=s.pub_photos||4;SETTINGS=s;renderMi();loadLeads();}renderImports(r.imports||[]);render();}
const issTxt=c=>(c.issues||[]).map(k=>t('iss_'+k)).join(', ');
const modBadge=c=>c.mod==='pending'?` <span class="badge b-ch" title="${esc(issTxt(c))}">⏳ ${t('mod')}</span>`:'';
function stLabel(s){return '<span class="badge '+({available:'b-av',sold:'b-sold',gone:'b-gone'}[s]||'b-gone')+'">'+t('st_'+(s||'available'))+'</span>';}
function render(){
  const q=(document.getElementById('q').value||'').toLowerCase(),f=document.getElementById('fst').value;
  const tb=document.getElementById('tb');tb.innerHTML='';
  CARS.filter(c=>{if(f==='nophoto'){if((c.photos||[]).length)return false;}else if(f==='mod'){if(c.mod!=='pending')return false;}else if(f&&c.status!==f)return false;if(!q)return true;return [c.vin,c.brand,c.model,c.grade,c.color,c.auction,c.lot].join(' ').toLowerCase().includes(q);})
  .forEach(c=>{const ph=c.photos||[];const cov=c.cover||ph[0];const tr=document.createElement('tr');
    tr.innerHTML=`<td>${cov?`<img class="thumb" src="${esc(img(cov))}">`:'<span class="thumb" style="display:inline-block"></span>'}</td>
    <td><b>${esc(c.brand||'')} ${esc(c.model||'')}</b><div class="small muted">${esc(c.grade||'')} ${c.color?'· '+esc(c.color):''} ${ph.length?'· 📷'+ph.length:''}${(c.link||(c.photo_urls||[]).length)?' · 🔗':''}</div></td>
    <td style="font-family:monospace;font-size:12.5px;white-space:nowrap">${esc(c.vin)}</td><td style="white-space:nowrap">${esc(c.ym||'')}</td><td class="num">${fmt(c.km)}</td><td>${esc(c.score||'')}</td><td class="num">${fmt(c.price)}</td>
    ${IS_ADMIN?`<td class="num"><b>${fmt(c.final)}</b>${c.hidden?' <span class="badge b-gone">скрыто</span>':''}</td>`:''}
    <td>${stLabel(c.status)}${modBadge(c)}${c.mod==='pending'?`<div class="small" style="color:var(--warn)">${esc(issTxt(c))}${c.price_pending?' → '+fmt(c.price_pending)+' ₽':''}</div>`:''}</td><td class="small">${esc(c.auction||'')}${c.lot?' #'+esc(c.lot):''}${c.adate?'<div class="muted">'+esc(c.adate)+'</div>':''}</td>
    <td><button class="btn-ghost btn-sm" onclick="openMd('${esc(c.vin)}')">✎</button></td>`;tb.appendChild(tr);});
  const av=CARS.filter(c=>c.status==='available');
  document.getElementById('stats').innerHTML=`<div class="stat"><span>${t('s_total')}</span><b>${CARS.length}</b></div><div class="stat"><span>${t('s_av')}</span><b style="color:var(--good)">${av.length}</b></div><div class="stat"><span>${t('s_sold')}</span><b style="color:var(--bad)">${CARS.filter(c=>c.status==='sold').length}</b></div><div class="stat"><span>${t('s_noph')}</span><b style="color:var(--warn)">${av.filter(c=>!(c.photos||[]).length).length}</b></div><div class="stat"><span>${t('mod')}</span><b style="color:var(--warn)">${CARS.filter(c=>c.mod==='pending').length}</b></div>`;
  renderModQ();
}
function renderImports(list){const el=document.getElementById('imports');if(!list.length){el.classList.add('hide');return;}el.classList.remove('hide');el.innerHTML='<b>'+t('imports')+'</b><br>'+list.map(i=>`${esc((i.at||'').replace('T',' ').slice(0,16))} · ${esc(i.by)} · ${esc(i.file)} · ${i.rows} · +${i.new} / ~${i.changed} / sold ${i.sold} / −${i.missing}`).join('<br>');}

// ---------- разбор Excel ----------
const COLS={vin:[/арлын/,/vin/,/chassis/,/frame/,/车架/,/кузов.*номер|номер.*кузов/],code:[/^model\s*code/,/^model$/,/型号/,/код/],brand:[/марк|үйлдвэрлэгч/,/brand/,/make/,/品牌/,/марка/],model:[/загвар/,/vehicle\s*model/,/^vehicle$/,/车型/,/модель/],
 color:[/өнгө/,/colou?r/,/颜色/,/цвет/],ym:[/^он/,/year/,/年/,/год/],disp:[/disp/,/排量/,/объ[её]м/],ps:[/^ps$/,/power|hp/,/马力/,/мощн/],score:[/score|grade\s*point|rate/,/评分|评估/,/оценк/],
 grade:[/drive|grade|trim/,/配置/,/комплект/],km:[/гүйлт/,/mile|km|odo/,/里程/,/пробег/],price:[/үнэ/,/price|rub/,/价格|单价/,/цена/],status:[/төлөв/,/status/,/状态/,/статус/],
 auction:[/дуудлага\s*худалдаа$|эх\s*сурвалж/,/auction\s*\/?\s*source|^auction$|source/,/拍卖会|来源/,/аукцион$/],lot:[/^лот/,/lot/,/拍卖号|编号/,/лот/],adate:[/огноо/,/auction\s*date|sale\s*date/,/拍卖日期/,/дата/],
 link:[/холбоос/,/auction\s*link|^link|url/,/链接/,/ссылк/],photos:[/зураг/,/photo|image|pic/,/照片|图片/,/фото/]};
function normH(h){return String(h||'').toLowerCase().replace(/\s+/g,' ').trim();}
function mapCols(hdr){const m={};const used=new Set();
  // порядок важен: более специфичные поля раньше
  ['vin','adate','link','photos','auction','lot','code','brand','model','color','ym','disp','ps','score','grade','km','price','status'].forEach(k=>{
    for(let i=0;i<hdr.length;i++){if(used.has(i))continue;const h=normH(hdr[i]);if(!h)continue;if(COLS[k].some(re=>re.test(h))){m[k]=i;used.add(i);break;}}});
  return m;}
function ymNorm(v){if(v==null||v==='')return['',false];if(v instanceof Date)return[v.getFullYear()+'-'+String(v.getMonth()+1).padStart(2,'0'),false];
  const s=String(v).trim();let r;
  if(r=s.match(/^(\d{4})(\d{2})(?:\.0+)?$/))return[r[1]+'-'+r[2],false];
  if(r=s.match(/^(\d{4})[.\-\/](\d{1,2})[.\-\/]?(\d{1,2})?\.?$/)){const amb=(typeof v==='number')&&r[2]==='1';return[r[1]+'-'+r[2].padStart(2,'0'),amb];}
  if(r=s.match(/^(\d{4})$/))return[r[1],false];return[s,false];}
function numK(v){const s=String(v??'').toLowerCase().replace(/[\s,]/g,'');const m=s.match(/(\d+(?:\.\d+)?)(k|т)?/);if(!m)return 0;return Math.round(parseFloat(m[1])*(m[2]?1000:1));}
function numP(v){return parseInt(String(v??'').replace(/[^\d]/g,''))||0;}
function splitUrls(s){return String(s||'').split(/[\s,;]+/).filter(u=>/^https?:\/\/[^\s.]+\.[^\s]+$/i.test(u));}
function readXlsx(file){if(!file)return;const rd=new FileReader();rd.onload=e=>{try{const wb=XLSX.read(new Uint8Array(e.target.result),{type:'array',cellDates:true});parseWb(wb,file.name);}catch(err){alert('Excel: '+err.message);}};rd.readAsArrayBuffer(file);}
function parseWb(wb,fname){
  const ws=wb.Sheets[wb.SheetNames[0]];const rng=XLSX.utils.decode_range(ws['!ref']);
  const cell=(r,c)=>ws[XLSX.utils.encode_cell({r,c})];
  const val=(r,c)=>{const x=cell(r,c);return x?(x.v instanceof Date?x.v:(x.w!=null&&typeof x.v!=='number'?x.w:x.v)):'';};
  let hr=-1,map=null;for(let r=rng.s.r;r<=Math.min(rng.e.r,rng.s.r+15);r++){const hdr=[];for(let c=rng.s.c;c<=rng.e.c;c++)hdr.push(val(r,c));const m=mapCols(hdr);if(m.vin!=null){hr=r;map=m;break;}}
  if(hr<0){alert(t('no_vin_col'));return;}
  const rows=[];
  for(let r=hr+1;r<=rng.e.r;r++){
    const g=k=>map[k]!=null?val(r,rng.s.c+map[k]):'';const lk=k=>{if(map[k]==null)return'';const x=cell(r,rng.s.c+map[k]);return x&&x.l&&x.l.Target?x.l.Target:'';};
    const vin=String(g('vin')||'').trim();if(!vin)continue;
    // статус: колонка Status, иначе любая ячейка строки со словом SOLD
    let st=String(g('status')||'');if(!st){for(let c=rng.s.c;c<=rng.e.c;c++){const v=String(val(r,c)||'');if(/^(sold|已售|продан)/i.test(v.trim())){st=v;break;}}}
    const sold=/sold|已售|продан|reserved/i.test(st);
    const [ym,amb]=ymNorm(g('ym'));
    const urls=splitUrls(g('photos')).concat(splitUrls(lk('photos')));let link=splitUrls(g('link'))[0]||splitUrls(lk('link'))[0]||'';
    if(!link){for(let c=rng.s.c;c<=rng.e.c;c++){const x=cell(r,c);if(x&&x.l&&x.l.Target&&!urls.includes(x.l.Target)){link=x.l.Target;break;}}}
    rows.push({vin,code:String(g('code')||'').trim(),brand:String(g('brand')||'').trim(),model:String(g('model')||'').trim(),color:String(g('color')||'').trim(),ym:ym+(amb?'?':''),
      disp:String(g('disp')??'').trim(),ps:String(g('ps')??'').trim(),score:String(g('score')??'').trim(),grade:String(g('grade')||'').trim(),km:numK(g('km')),price:numP(g('price')),
      status:sold?'sold':'available',auction:String(g('auction')||'').trim(),lot:String(g('lot')||'').trim(),adate:(()=>{const v=g('adate');return v instanceof Date?v.toISOString().slice(0,10):String(v||'').trim();})(),link,photo_urls:urls});
  }
  PENDING={rows,file:fname};preview();
}
async function preview(){const box=document.getElementById('preview');box.classList.remove('hide');box.innerHTML='<p class="muted">…</p>';
  const r=await api('import',{rows:PENDING.rows,file:PENDING.file,dry:1});if(!r.ok){box.innerHTML='<p style="color:var(--bad)">'+esc(r.err||'error')+'</p>';return;}
  const d=r.diff;const li=(arr,fn)=>arr.length?'<ul class="small" style="margin:4px 0 10px;max-height:180px;overflow:auto">'+arr.map(fn).join('')+'</ul>':'';
  const chs=x=>Object.entries(x.ch).map(([k,v])=>`${esc(k)}: ${esc(v[0])} → <b>${esc(v[1])}</b>`).join(', ');
  box.innerHTML=`<h3 style="margin-top:12px">${t('pv_title')} — ${esc(PENDING.file)} (${PENDING.rows.length})</h3>
   <p><span class="badge b-new">${t('pv_new')}: ${d.new.length}</span> <span class="badge b-ch">${t('pv_changed')}: ${d.changed.length}</span> <span class="badge b-sold">${t('pv_sold')}: ${d.sold.length}</span> <span class="badge b-gone">${t('pv_missing')}: ${d.missing.length}</span> <span class="badge b-gone">${t('pv_same')}: ${d.same}</span>${d.bad?` <span class="badge b-sold">${t('pv_bad')}: ${d.bad}</span>`:''}</p>
   ${r.partner?`<p class="small muted">${t('pv_auto')} ${t('mod_note')}</p>`:''}
   ${(r.partner&&d.mod.length)?`<p><span class="badge b-ch">⏳ ${t('pv_mod')}: ${d.mod.length}</span></p>`+li(d.mod,x=>`<li>${esc(x.vin)} — ${esc(x.name)}: <b style="color:var(--warn)">${esc(x.issues.map(k=>t('iss_'+k)).join(', '))}</b></li>`):''}
   ${li(d.new,x=>`<li>${esc(x.vin)} — ${esc(x.name)} ${x.price?fmt(x.price)+' ₽':''} ${x.status==='sold'?stLabel('sold'):''}${(x.issues&&x.issues.length)?' <span class="small" style="color:var(--warn)">('+esc(x.issues.map(k=>t('iss_'+k)).join(', '))+')</span>':''}</li>`)}
   ${li(d.sold,x=>`<li>${stLabel('sold')} ${esc(x.vin)} — ${esc(x.name)}</li>`)}
   ${li(d.changed,x=>`<li>${esc(x.vin)} — ${esc(x.name)}: ${chs(x)}</li>`)}
   ${d.missing.length?`<p class="small">${t('pv_missing_act')} <select id="pv_miss" style="width:auto"><option value="hide">${t('m_hide')}</option><option value="sold">${t('m_sold')}</option><option value="keep">${t('m_keep')}</option></select></p>${li(d.missing,x=>`<li>${esc(x.vin)} — ${esc(x.name)}</li>`)}`:''}
   <div class="row"><button class="btn" onclick="applyImport(this)">${t('apply')}</button><button class="btn-ghost" onclick="cancelImport()">${t('cancel')}</button></div>`;}
async function applyImport(b){b.disabled=true;const m=document.getElementById('pv_miss');const r=await api('import',{rows:PENDING.rows,file:PENDING.file,missing:m?m.value:'hide'});if(r.ok){document.getElementById('preview').innerHTML='<p style="color:var(--good)">'+t('applied')+'</p>';PENDING=null;load();}else{b.disabled=false;alert(r.err||'error');}}
function cancelImport(){PENDING=null;const b=document.getElementById('preview');b.classList.add('hide');b.innerHTML='';}

// ---------- фото ----------
function downscale(file){return new Promise(res=>{const rd=new FileReader();rd.onload=()=>{const im=new Image();im.onload=()=>{const max=1600;let w=im.width,h=im.height;if(w>max||h>max){if(w>=h){h=Math.round(h*max/w);w=max;}else{w=Math.round(w*max/h);h=max;}}const cv=document.createElement('canvas');cv.width=w;cv.height=h;cv.getContext('2d').drawImage(im,0,0,w,h);res(cv.toDataURL('image/jpeg',0.85));};im.onerror=()=>res(null);im.src=rd.result;};rd.readAsDataURL(file);});}
const digits=s=>String(s||'').replace(/\D/g,'').replace(/^0+/,'');
function vinFromName(name){const n=String(name).toUpperCase().replace(/\.[A-Z0-9]+$/,'');const flat=n.replace(/[^A-Z0-9]/g,'');
  let best=null;for(const c of CARS){const v=c.vin.toUpperCase().replace(/[^A-Z0-9]/g,'');if(v&&flat.includes(v)){if(!best||v.length>best.l)best={vin:c.vin,l:v.length};}}
  if(best)return best.vin;
  // запасной вариант: совпали цифры серийного номера (>=6) и код кузова
  for(const c of CARS){const parts=c.vin.toUpperCase().split('-');const ser=digits(parts[parts.length-1]);if(ser.length>=5&&digits(n).includes(ser)&&flat.includes(parts[0].replace(/[^A-Z0-9]/g,'')))return c.vin;}
  return null;}
async function bulkPhotos(files){const log=document.getElementById('phlog');const fs=Array.from(files||[]);const bad=[];let ok=0;
  for(const f of fs){const vin=vinFromName(f.name);if(!vin){bad.push(f.name);continue;}log.textContent=t('uploading')+' '+f.name;const data=await downscale(f);if(!data){bad.push(f.name);continue;}const r=await api('photo_up',{vin,data});if(r.ok)ok++;else bad.push(f.name+' ('+(r.err||'')+')');}
  log.innerHTML=`${t('ph_ok')}: <b>${ok}</b>`+(bad.length?`<br><span style="color:var(--bad)">${t('ph_nomatch')}</span> ${bad.map(esc).join(', ')}`:'');load();}

// ---------- карточка ----------
function openMd(vin){const c=CARS.find(x=>x.vin===vin);if(!c)return;CUR=JSON.parse(JSON.stringify(c));const g=id=>document.getElementById(id);
  g('md_t').textContent=`${c.brand||''} ${c.model||''} · ${c.vin}`;g('m_status').value=c.status||'available';g('m_price').value=c.price||'';g('m_km').value=c.km||'';g('m_ym').value=c.ym||'';
  g('m_auction').value=c.auction||'';g('m_lot').value=c.lot||'';g('m_adate').value=c.adate||'';g('m_color').value=c.color||'';g('m_link').value=c.link||'';g('m_urls').value=(c.photo_urls||[]).join('\n');
  ['m_status','m_price','m_km','m_ym'].forEach(id=>{g(id).disabled=!IS_ADMIN;});g('m_ro').style.display=IS_ADMIN?'none':'';g('m_iss').innerHTML=c.mod==='pending'?`⏳ <b>${t('mod')}:</b> ${esc(issTxt(c))}${c.price_pending?` — ${fmt(c.price)} → <b>${fmt(c.price_pending)} ₽</b>`:''}${c.status_pending?' — '+t('st_sold')+' → '+t('st_available'):''}`+(IS_ADMIN?` <button class="btn btn-sm" onclick="modAct('approve','${esc(c.vin)}')">Одобрить</button> <button class="btn-ghost btn-sm" onclick="modAct('reject','${esc(c.vin)}')">Отклонить</button>`:''):'';g('m_iss').style.display=c.mod==='pending'?'':'none';if(IS_ADMIN){g('m_override').value=c.price_override||'';g('m_hidden').checked=!!c.hidden;}g('m_hint').textContent='';renderPh();g('md').style.display='grid';}
function closeMd(){document.getElementById('md').style.display='none';CUR=null;}
function renderPh(){const box=document.getElementById('m_ph');box.innerHTML='';(CUR.photos||[]).forEach((u,i)=>{const isC=(CUR.cover||CUR.photos[0])===u;const w=document.createElement('span');w.className='ph'+(isC?' cover':'');
  w.innerHTML=`<img src="${esc(img(u))}"><button class="x" title="remove">✕</button><button class="st">${isC?'★':'☆'}</button>`;w.querySelector('.x').onclick=()=>{CUR.photos.splice(i,1);if(CUR.cover===u)CUR.cover=CUR.photos[0]||'';renderPh();};w.querySelector('.st').onclick=()=>{CUR.cover=u;renderPh();};box.appendChild(w);});}
function mdFields(){const g=id=>document.getElementById(id);const f={auction:g('m_auction').value.trim(),lot:g('m_lot').value.trim(),adate:g('m_adate').value.trim(),color:g('m_color').value.trim(),link:g('m_link').value.trim(),photo_urls:g('m_urls').value.split(/\s+/).filter(Boolean),photos:CUR.photos||[],cover:CUR.cover||''};
  if(IS_ADMIN){Object.assign(f,{status:g('m_status').value,price:+g('m_price').value||0,km:+g('m_km').value||0,ym:g('m_ym').value.trim()});f.price_override=+g('m_override').value||0;f.hidden=g('m_hidden').checked;}return f;}
async function modAct(act,vin){const r=await api(act,{vin});if(r.ok){closeMd();load();}else alert(r.err||'error');}
function renderModQ(){const box=document.getElementById('modq');if(!box)return;const list=CARS.filter(c=>c.mod==='pending');box.style.display=list.length?'':'none';if(!list.length)return;
  box.querySelector('tbody').innerHTML=list.map(c=>`<tr><td><b>${esc(c.brand||'')} ${esc(c.model||'')}</b><div class="small muted">${esc(c.vin)} · ${esc(c.ym||'—')} · ${fmt(c.km)} км · ${esc(c.by||'')}</div></td><td class="small" style="color:var(--warn)">${esc(issTxt(c))}</td><td class="num">${fmt(c.price)}${c.price_pending?'<br>→ <b>'+fmt(c.price_pending)+'</b>':''}</td>`+
  `<td style="white-space:nowrap"><button class="btn btn-sm" onclick="modAct('approve','${esc(c.vin)}')">Одобрить</button> <button class="btn-ghost btn-sm" onclick="openMd('${esc(c.vin)}')">✎</button> <button class="btn-ghost btn-sm" onclick="modAct('reject','${esc(c.vin)}')">Отклонить</button></td></tr>`).join('');}
async function saveMd(){const r=await api('update',{vin:CUR.vin,fields:mdFields()});if(r.ok){closeMd();load();}else alert(r.err||'error');}
async function carPhotos(files){const h=document.getElementById('m_hint');for(const f of Array.from(files||[])){h.textContent=t('uploading')+' '+f.name;const data=await downscale(f);if(!data)continue;const r=await api('photo_up',{vin:CUR.vin,data});if(r.ok){CUR.photos=(CUR.photos||[]).concat([r.url]);if(!CUR.cover)CUR.cover=r.url;}}h.textContent=t('saved');renderPh();load();}
async function fetchPhotos(){const h=document.getElementById('m_hint'),b=document.getElementById('m_fetch');
  // сначала сохраняем введённые ссылки
  const s=await api('update',{vin:CUR.vin,fields:mdFields()});if(!s.ok){alert(s.err||'error');return;}
  b.disabled=true;h.textContent=t('fetching');const r=await api('fetch_photos',{vin:CUR.vin});b.disabled=false;
  if(r.ok){CUR.photos=r.car.photos||[];CUR.cover=r.car.cover||'';renderPh();h.textContent=`${t('got')}: ${r.got}`+(r.fail&&r.fail.length?` · ${t('failed')}: ${r.fail.length}`:'');load();}else h.textContent=r.err||'error';}
async function fetchAll(){const b=document.getElementById('fetchAll');const todo=CARS.filter(c=>c.status!=='gone'&&[c.link].concat(c.photo_urls||[]).some(u=>u&&!(c.fetched||[]).includes(u)));if(!todo.length){alert('0');return;}b.disabled=true;let got=0;
  for(let i=0;i<todo.length;i++){b.textContent=`${t('fetching')} ${i+1}/${todo.length}`;const r=await api('fetch_photos',{vin:todo[i].vin});if(r.ok)got+=r.got;}
  b.disabled=false;b.textContent=t('fetch_all');alert(`${t('got')}: ${got}`);load();}
async function loadLeads(){const tb=document.getElementById('ld_tb');if(!tb)return;const r=await api('leads');if(!r.ok)return;tb.innerHTML='';
  if(!r.leads.length){tb.innerHTML='<tr><td colspan="6" class="muted">Заявок пока нет</td></tr>';return;}
  r.leads.forEach((l,i)=>{const tr=document.createElement('tr');if(l.done)tr.style.opacity=.5;tr.innerHTML=`<td class="small" style="white-space:nowrap">${esc((l.at||'').replace('T',' ').slice(0,16))}</td><td class="small">${esc(l.car)}</td><td>${esc(l.name)}</td><td><b>${esc(l.phone)}</b></td><td class="small">${esc(l.comment)}</td><td><input type="checkbox" style="width:auto" ${l.done?'checked':''}></td>`;
    tr.querySelector('input').onchange=async e=>{await api('lead_done',{i,done:e.target.checked?1:0});loadLeads();};tb.appendChild(tr);});}
// ---------- фото моделей (Wikimedia) ----------
let SETTINGS=null, CM_KEY='';
const mkey=c=>((c.brand||'')+'|'+(c.model||'')).trim().toLowerCase();
function renderMi(){const tb=document.getElementById('mi_tb');if(!tb||!SETTINGS)return;const g={};
  CARS.filter(c=>c.status!=='gone').forEach(c=>{const k=mkey(c);if(!g[k])g[k]={name:(c.brand+' '+c.model).trim(),n:0,noph:0};g[k].n++;if(!(c.photos||[]).length)g[k].noph++;});
  const mi=SETTINGS.model_img||{};tb.innerHTML='';
  Object.entries(g).sort((a,b)=>b[1].noph-a[1].noph).forEach(([k,v])=>{const im=mi[k];const tr=document.createElement('tr');
    tr.innerHTML=`<td>${im?`<img class="thumb" src="${esc(/^https?:/.test(im.url)?im.url:im.url)}">`:''}</td><td><b>${esc(v.name)}</b></td><td class="num">${v.n}</td><td class="num">${v.noph}</td>
    <td class="small">${im?`${esc(im.author||'—')} · ${esc(im.license)} · <a href="${esc(im.src)}" target="_blank" rel="noopener">источник</a>`:'<span class="muted">силуэт</span>'}</td>
    <td style="white-space:nowrap"><button class="btn-ghost btn-sm">${im?'Сменить':'Найти фото'}</button>${im?' <button class="btn-ghost btn-sm" data-x="1">✕</button>':''}</td>`;
    tr.querySelector('button').onclick=()=>cmOpen(k,v.name);const x=tr.querySelector('[data-x]');if(x)x.onclick=async()=>{await api('model_img_set',{key:k,clear:1});load();};tb.appendChild(tr);});}
function cmOpen(k,name){CM_KEY=k;document.getElementById('cm_q').value=name;document.getElementById('cm_res').innerHTML='';document.getElementById('cm').style.display='grid';cmSearch();}
async function cmSearch(){const box=document.getElementById('cm_res');box.innerHTML='<p class="muted">…</p>';const r=await api('commons_search',{q:document.getElementById('cm_q').value});
  if(!r.ok){box.innerHTML='<p style="color:var(--bad)">'+esc(r.err||'error')+'</p>';return;}if(!r.items.length){box.innerHTML='<p class="muted">Ничего со свободной лицензией не нашлось — попробуйте другой запрос (напр. «Toyota Harrier XU60»).</p>';return;}
  box.innerHTML='';r.items.forEach(it=>{const d=document.createElement('div');d.style.cssText='border:1px solid var(--line);border-radius:10px;overflow:hidden;cursor:pointer;background:#fff';
    d.innerHTML=`<img src="${esc(it.thumb)}" style="width:100%;height:110px;object-fit:cover;display:block"><div class="small" style="padding:6px 8px"><b>${esc(it.license)}</b><br><span class="muted">${esc(it.author||'—')}</span></div>`;
    d.onclick=async()=>{d.style.opacity=.5;const s=await api('model_img_set',{key:CM_KEY,thumb:it.thumb,author:it.author,license:it.license,src:it.src});if(s.ok){document.getElementById('cm').style.display='none';load();}else{d.style.opacity=1;alert(s.err||'error');}};box.appendChild(d);});}
async function delCar(){if(!confirm('Удалить авто '+CUR.vin+' со склада совсем?'))return;const r=await api('delete',{vin:CUR.vin});if(r.ok){closeMd();load();}}
async function saveSettings(){const r=await api('settings',{markup_pct:+s_pct.value||0,markup_fix:+s_fix.value||0,round:+s_round.value||10000,sold_days:+s_days.value||30,only_photos:s_onlyph.checked?1:0,no_model_img:s_nomi.checked?1:0,lead_email:s_email.value.trim(),pub_photos:+s_pubph.value||4});if(r.ok)load();else alert('Ошибка');}

// drag & drop
[['dropx',f=>readXlsx(f[0])],['dropp',f=>bulkPhotos(f)]].forEach(([id,fn])=>{const el=document.getElementById(id);el.addEventListener('dragover',e=>{e.preventDefault();el.classList.add('over');});el.addEventListener('dragleave',()=>el.classList.remove('over'));el.addEventListener('drop',e=>{e.preventDefault();el.classList.remove('over');fn(e.dataTransfer.files);});});
applyLang();load();
</script>
</body></html>
