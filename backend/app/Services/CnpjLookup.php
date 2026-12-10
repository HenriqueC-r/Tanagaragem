<?php

namespace App\Services;

use App\Support\Document;
use App\Support\PersonName;
use Illuminate\Support\Facades\Http;

class CnpjLookup
{
    /**
     * Consulta o CNPJ na BrasilAPI.
     * - devolve um resumo se encontrou;
     * - devolve null se o CNPJ não existe;
     * - lança exceção se a API estiver fora do ar ou limitando acessos
     *   (quem chama decide o que fazer, por exemplo deixar a conta pendente).
     */
    public function find(string $cnpj): ?array
    {
        $cnpj = Document::cnpj($cnpj);

        $response = Http::timeout(10)
            ->acceptJson()
            ->get("https://brasilapi.com.br/api/cnpj/v1/{$cnpj}");

        if (in_array($response->status(), [400, 404], true)) {
            return null;
        }

        $response->throw();
        $data = $response->json();

        $isMei = (bool) ($data['opcao_pelo_mei'] ?? false);
        $nature = (string) ($data['natureza_juridica'] ?? '');

        // MEI e empresário individual: a razão social é o nome do próprio titular.
        // Nas demais empresas ela é só o nome da empresa, e não prova nada sobre pessoas.
        $isIndividual = $isMei || str_contains(PersonName::normalize($nature), 'EMPRESARIO INDIVIDUAL');

        return [
            'cnpj' => $cnpj,
            'legal_name' => $data['razao_social'] ?? null,
            'status' => $data['descricao_situacao_cadastral'] ?? null,
            'is_active' => ($data['descricao_situacao_cadastral'] ?? null) === 'ATIVA',
            'is_mei' => $isMei,
            'is_individual' => $isIndividual,
            'legal_nature' => $data['natureza_juridica'] ?? null,
            'main_activity' => $data['cnae_fiscal_descricao'] ?? null,
            // Só sócios pessoa física (identificador 2). Se a API não informar, inclui.
            'partners' => collect($data['qsa'] ?? [])
                ->filter(fn ($partner) => (int) ($partner['identificador_de_socio'] ?? 2) === 2)
                ->map(fn ($partner) => [
                    'name' => (string) ($partner['nome_socio'] ?? ''),
                    'cpf_digits' => $this->visibleCpfDigits($partner['cnpj_cpf_do_socio'] ?? null),
                ])
                ->filter(fn (array $partner) => $partner['name'] !== '')
                ->values()
                ->all(),
        ];
    }

    /**
     * Esta pessoa parece ser a titular ou sócia da empresa?
     *
     * - MEI / empresário individual: o nome dela precisa bater com a razão social.
     * - Demais empresas: precisa bater com o nome de um sócio pessoa física e, quando
     *   a Receita publica os dígitos do meio do CPF do sócio (***123456**), eles
     *   precisam bater com o CPF informado no cadastro.
     *
     * Reduz enganos e tentativas ao acaso, mas NÃO prova que a pessoa é quem diz ser:
     * o nome de um titular é público. A prova de verdade vem da verificação de e-mail
     * (ou da análise manual) antes de liberar os anúncios.
     */
    public function matchesOwner(array $company, string $personName, string $cpf): bool
    {
        if ($company['is_individual'] ?? false) {
            return PersonName::matches($personName, (string) ($company['legal_name'] ?? ''));
        }

        $middleDigits = substr(Document::cpf($cpf), 3, 6);

        foreach ($company['partners'] ?? [] as $partner) {
            if (! PersonName::matches($personName, (string) $partner['name'])) {
                continue;
            }

            $visible = $partner['cpf_digits'] ?? null;

            if ($visible === null || $visible === $middleDigits) {
                return true;
            }
        }

        return false;
    }

    /** Os 6 dígitos do meio do CPF que a Receita publica (***123456**), ou null. */
    private function visibleCpfDigits(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return match (strlen($digits)) {
            6 => $digits,
            11 => substr($digits, 3, 6),
            default => null,
        };
    }
}
