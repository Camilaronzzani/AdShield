<?php
declare(strict_types=1);
require __DIR__.'/../src/Analyzer.php';
require __DIR__.'/../src/OpenAIAnalyzer.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function respond(array $data,int $status=200): never { http_response_code($status); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(['error'=>'Método não permitido.'],405);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 6000000) respond(['error'=>'Arquivo muito grande.'],413);
try {
    $ad = Analyzer::validate($_POST);
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 4*1024*1024 || !is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('Imagem inválida ou maior que 4 MB.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime,['image/jpeg','image/png','image/webp'],true) || !getimagesize($file['tmp_name'])) throw new InvalidArgumentException('Use uma imagem JPEG, PNG ou WebP válida.');
        $image = 'data:'.$mime.';base64,'.base64_encode(file_get_contents($file['tmp_name']));
    }
    $rules = Analyzer::rules($ad);
    $ai = ['status'=>'disabled','message'=>'IA não solicitada.'];
    if (($_POST['ai'] ?? '') === '1') {
        try { $ai = OpenAIAnalyzer::analyze($ad,$image); }
        catch (Throwable $e) { $ai = ['status'=>'error','message'=>'Análise por IA indisponível. Verifique configuração, modelo e créditos. As regras continuam disponíveis.']; }
    }
    respond(['ad'=>$ad,'rules'=>$rules,'ai'=>$ai,'image_provided'=>$image!==null]);
} catch (InvalidArgumentException $e) { respond(['error'=>$e->getMessage()],422); }
catch (Throwable $e) { respond(['error'=>'Erro interno ao analisar o anúncio.'],500); }
