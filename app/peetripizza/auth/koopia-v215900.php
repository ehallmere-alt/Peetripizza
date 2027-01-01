<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.59 — the daily copy of a kitchen's data, moved here from api/backup.php, so that Robinsoni OS's own reader
 * (os-feed) makes it too. Before, only the kitchen app did: a pizzeria without an open tablet had no copy at all.
 * Copies: private_data/backups/<id>/<date>/, kept 14 days. Nothing is sent anywhere.
 */
// The kitchen data files of one pizzeria (each guarded by its own .lock used by the API that writes it).
const PP1716B_NAMES=['internal-status','pickup','dough','wait','print-log','analytics','analytics-days','handed'];
function pp1716b_copy(string $dir,int $id,string $target): int {
 if(!is_dir($target)&&!@mkdir($target,0700,true))return -1;
 $n=0;
 foreach(PP1716B_NAMES as $name){
  $src=$dir.'/'.$name.'-'.$id.'.json';if(!is_file($src))continue;
  $lock=@fopen($dir.'/'.($name==='analytics-days'?'analytics':$name).'-'.$id.'.lock','c');if($lock)flock($lock,LOCK_SH); // v21.0.41: the days are written under the lock of «analytics»
  $ok=@copy($src,$target.'/'.$name.'.json.tmp')&&@rename($target.'/'.$name.'.json.tmp',$target.'/'.$name.'.json');
  if($lock){flock($lock,LOCK_UN);fclose($lock);}
  if($ok)$n++;
 }
 @file_put_contents($target.'/meta.json',json_encode(['at'=>time(),'files'=>$n]));
 return $n;
}
function pp1716b_list(string $root): array {
 $out=[];
 foreach((array)@scandir($root) as $d){
  if(!is_string($d)||!preg_match('/^\d{4}-\d{2}-\d{2}(-enne)?$/',$d)||!is_dir($root.'/'.$d))continue;
  $meta=json_decode((string)@file_get_contents($root.'/'.$d.'/meta.json'),true);
  $out[]=['date'=>$d,'at'=>(int)($meta['at']??0),'files'=>(int)($meta['files']??0)];
 }
 usort($out,fn($a,$b)=>$b['at']<=>$a['at']);
 return $out;
}
function pp1716b_rmdir(string $path): void {foreach((array)@scandir($path) as $f){if($f==='.'||$f==='..'||!is_string($f))continue;@unlink($path.'/'.$f);}@rmdir($path);}
/** v21.0.61: the sales history (numbers of each day, no customer data) also once a month, kept a year: backups/<id>/kuud/2027-01.json. */
const PP216100_MONTHS=12;
function pp216100_month(string $root,string $today): bool {
 $src=$root.'/'.$today.'/analytics-days.json';$dir=$root.'/kuud';$to=$dir.'/'.substr($today,0,7).'.json';$made=false;
 if(!is_file($to)&&is_file($src)&&is_array(json_decode((string)@file_get_contents($src),true))&&(is_dir($dir)||@mkdir($dir,0700,true)))$made=@copy($src,$to.'.tmp')&&@rename($to.'.tmp',$to);
 $F=glob($dir.'/20??-??.json')?:[];sort($F);foreach(array_slice($F,0,max(0,count($F)-PP216100_MONTHS)) as $x)@unlink($x);
 return $made;
}
/** Newest daily copy among these pizzerias: [time, how many have one, months kept]. */
function pp216100_copies(string $dir,array $ids): array {
 $at=0;$n=0;$m=0;
 foreach($ids as $id){$l=pp1716b_list($dir.'/backups/'.(int)$id);if($l){$n++;$at=max($at,(int)$l[0]['at']);}$m=max($m,count(glob($dir.'/backups/'.(int)$id.'/kuud/20??-??.json')?:[]));}
 return [$at,$n,$m];
}
/** Today's copy if there is none yet, and the old ones away. The caller holds backups/<id>/.lock. */
function pp215900_daily(string $dir,int $id): bool {
 $root=$dir.'/backups/'.$id;$now=new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn'));$today=$now->format('Y-m-d');
 $made=!is_file($root.'/'.$today.'/meta.json')&&pp1716b_copy($dir,$id,$root.'/'.$today)>=0;
 pp216100_month($root,$today);
 // Keep 14 days (and the "before restore" copies for the same time).
 $limit=$now->modify('-14 days')->format('Y-m-d');
 foreach(pp1716b_list($root) as $b)if(substr($b['date'],0,10)<$limit)pp1716b_rmdir($root.'/'.$b['date']);
 return $made;
}
/** The same from the OS reader: never waits, never throws. */
function pp215900_auto(string $dir,int $id): void {
 $root=$dir.'/backups/'.$id;$d=(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d');
 if(is_file($root.'/'.$d.'/meta.json')||(!is_dir($root)&&!@mkdir($root,0700,true)))return;
 $l=@fopen($root.'/.lock','c');if(!$l)return;if(flock($l,LOCK_EX|LOCK_NB)){pp215900_daily($dir,$id);flock($l,LOCK_UN);}fclose($l);
}
