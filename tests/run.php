<?php
declare(strict_types=1);
require __DIR__.'/../src/Analyzer.php';
require __DIR__.'/../src/OpenAIAnalyzer.php';
function check(bool $condition,string $label): void { if (!$condition) { fwrite(STDERR,"FAIL: $label\n"); exit(1); } echo "PASS: $label\n"; }
$base=['title'=>'Celular','description'=>'Celular usado em bom estado, com caixa e carregador original.','price'=>3100,'reference'=>3200,'age'=>365];
$r=Analyzer::rules(Analyzer::validate($base));check($r['score']===0 && $r['level']==='low','Anúncio sem sinais');
$r=Analyzer::rules(Analyzer::validate(array_replace($base,['price'=>700,'age'=>2,'description'=>'Pix antecipado'])));check($r['score']===100 && $r['level']==='high','Múltiplos sinais com limite 100');
$r=Analyzer::rules(Analyzer::validate(array_replace($base,['price'=>2000,'age'=>2])));check($r['level']==='medium','Risco moderado');
$r=Analyzer::rules(Analyzer::validate(array_replace($base,['age'=>2])));check($r['level']==='low','Conta recente sozinha não gera alto risco');
foreach ([['reference'=>0],['price'=>-1],['age'=>-3],['title'=>''],['age'=>'x']] as $invalid) {try{Analyzer::validate(array_replace($base,$invalid));check(false,'Rejeição de dados inválidos');}catch(InvalidArgumentException){check(true,'Rejeição de '.array_key_first($invalid));}}
putenv('OPENAI_API_KEY');check(OpenAIAnalyzer::analyze($base,null)['status']==='disabled','Modo sem chave explicitamente identificado');
