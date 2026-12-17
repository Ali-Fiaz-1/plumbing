<?php
$base='http://127.0.0.1:8100'; $urls=['/index.php','/services.php','/about.php','/contact.php','/thanks.php','/robots.txt','/sitemap.xml','/admin/'];
$out=[];
foreach($urls as $u){
  $ch=curl_init($base.$u);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_FOLLOWLOCATION=>0,CURLOPT_HEADER=>0]);
  $h=curl_exec($ch);$st=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
  $r=['status'=>$st];
  if($st==200&&strpos($u,'.php')!==false){
    $d=new DOMDocument;@$d->loadHTML($h);$x=new DOMXPath($d);
    $r['title']=trim($x->evaluate('string(//title)'));
    $r['description']=$x->evaluate('string(//meta[@name="description"]/@content)');
    $r['h1']=trim(preg_replace('/\s+/',' ',$x->evaluate('string(//h1)')));
    $r['canonical']=$x->evaluate('string(//link[@rel="canonical"]/@href)')?:'MISSING';
    $r['robots']=$x->evaluate('string(//meta[@name="robots"]/@content)')?:'none';
    $r['og']=$x->query('//meta[starts-with(@property,"og:")]')->length;
    $r['schema']=preg_match('/"@type":"([^"]+)"/',$h,$m)?$m[1]:'none';
    $imgs=$x->query('//img');$r['images']=$imgs->length;$na=0;foreach($imgs as $i)if(!$i->hasAttribute('alt'))$na++;$r['img_missing_alt']=$na;
    $r['words']=str_word_count(strip_tags(preg_replace('/<(script|style)\b.*?<\/\1>/si','',$h)));
  }
  $out[$u]=$r;
}
file_put_contents(__DIR__.'/baseline.json',json_encode($out,JSON_PRETTY_PRINT));
foreach($out as $u=>$r)echo str_pad($u,14),json_encode($r,JSON_UNESCAPED_SLASHES),"\n";
