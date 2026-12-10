<?php
declare(strict_types=1);

final class Analyzer
{
    public static function validate(array $input): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $price = filter_var($input['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $reference = filter_var($input['reference'] ?? null, FILTER_VALIDATE_FLOAT);
        $age = filter_var($input['age'] ?? null, FILTER_VALIDATE_INT);
        if ($title === '' || strlen($title) > 180 || strlen($description) > 6000 || $price === false || $price <= 0 || $price > 100000000 || $reference === false || $reference <= 0 || $reference > 100000000 || $age === false || $age < 0 || $age > 50000) {
            throw new InvalidArgumentException('Confira título, descrição, valores positivos e idade da conta.');
        }
        return compact('title', 'description', 'price', 'reference', 'age');
    }

    public static function rules(array $ad): array
    {
        $deviation = round(($ad['price'] / $ad['reference'] - 1) * 100, 1);
        $signals = [];
        $score = 0;
        if ($deviation <= -60) { $score += 40; $signals[] = ['type'=>'price','message'=>'Preço mais de 60% abaixo da referência informada.','weight'=>40]; }
        elseif ($deviation <= -30) { $score += 20; $signals[] = ['type'=>'price','message'=>'Preço pelo menos 30% abaixo da referência informada.','weight'=>20]; }
        if ($ad['age'] <= 7) { $score += 20; $signals[] = ['type'=>'account','message'=>'Conta criada há no máximo 7 dias. Não comprova fraude.','weight'=>20]; }
        if (strlen($ad['description']) < 40) { $score += 10; $signals[] = ['type'=>'description','message'=>'Descrição curta: solicite informações verificáveis.','weight'=>10]; }
        if (preg_match('/\b(pix antecipado|pague antes|dep[oó]sito antecipado|fora da plataforma)\b/iu', $ad['description'])) {
            $score += 30; $signals[] = ['type'=>'payment','message'=>'Expressão relacionada a pagamento antecipado ou externo; contexto deve ser revisado.','weight'=>30];
        }
        $level = $score >= 60 ? 'high' : ($score >= 30 ? 'medium' : 'low');
        return ['score'=>$score,'level'=>$level,'deviation'=>$deviation,'signals'=>$signals,'recommendation'=>match($level){'high'=>'Priorizar revisão humana','medium'=>'Solicitar informações adicionais','low'=>'Sem alerta relevante nas regras'}];
    }
}
