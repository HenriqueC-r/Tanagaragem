<?php

namespace Tests\Unit;

use App\Services\CnpjLookup;
use PHPUnit\Framework\TestCase;

class CnpjOwnershipTest extends TestCase
{
    // CPF 390.533.447-05: os 6 dígitos do meio, que a Receita publica, são 533447.
    private const CPF = '39053344705';

    public function test_individual_company_matches_the_owner_name(): void
    {
        $company = $this->individual('11.222.333 JOAO CARLOS PEREIRA');

        $this->assertTrue($this->lookup()->matchesOwner($company, 'João Carlos Pereira', self::CPF));
        $this->assertTrue($this->lookup()->matchesOwner($company, 'João Pereira', self::CPF));
    }

    public function test_individual_company_rejects_other_names(): void
    {
        $company = $this->individual('11.222.333 JOAO CARLOS PEREIRA');

        $this->assertFalse($this->lookup()->matchesOwner($company, 'Carlos Pereira', self::CPF));
        $this->assertFalse($this->lookup()->matchesOwner($company, 'João Carlos', self::CPF));
        $this->assertFalse($this->lookup()->matchesOwner($company, 'Maria Souza', self::CPF));
    }

    public function test_company_name_of_a_regular_company_never_counts_as_a_person(): void
    {
        $company = $this->company([]);

        $this->assertFalse($this->lookup()->matchesOwner($company, 'Auto Dourados', self::CPF));
        $this->assertFalse($this->lookup()->matchesOwner($company, 'Comercio Veiculos', self::CPF));
        $this->assertFalse($this->lookup()->matchesOwner($company, 'Auto Dourados Comercio de Veiculos Ltda', self::CPF));
    }

    public function test_partner_with_same_name_and_same_cpf_digits_matches(): void
    {
        $company = $this->company([['name' => 'MARIA DAS DORES SILVA', 'cpf_digits' => '533447']]);

        $this->assertTrue($this->lookup()->matchesOwner($company, 'Maria das Dores Silva', self::CPF));
    }

    public function test_partner_with_same_name_but_different_cpf_digits_does_not_match(): void
    {
        $company = $this->company([['name' => 'MARIA DAS DORES SILVA', 'cpf_digits' => '111222']]);

        $this->assertFalse($this->lookup()->matchesOwner($company, 'Maria das Dores Silva', self::CPF));
    }

    public function test_partner_without_published_cpf_digits_is_compared_by_name_only(): void
    {
        $company = $this->company([['name' => 'MARIA DAS DORES SILVA', 'cpf_digits' => null]]);

        $this->assertTrue($this->lookup()->matchesOwner($company, 'Maria Silva', self::CPF));
        $this->assertFalse($this->lookup()->matchesOwner($company, 'Maria Souza', self::CPF));
    }

    public function test_any_matching_partner_is_enough(): void
    {
        $company = $this->company([
            ['name' => 'ANTONIO LIMA', 'cpf_digits' => '000000'],
            ['name' => 'MARIA DAS DORES SILVA', 'cpf_digits' => '533447'],
        ]);

        $this->assertTrue($this->lookup()->matchesOwner($company, 'Maria Silva', self::CPF));
    }

    private function lookup(): CnpjLookup
    {
        return new CnpjLookup;
    }

    private function individual(string $legalName): array
    {
        return ['is_individual' => true, 'legal_name' => $legalName, 'partners' => []];
    }

    private function company(array $partners): array
    {
        return [
            'is_individual' => false,
            'legal_name' => 'AUTO DOURADOS COMERCIO DE VEICULOS LTDA',
            'partners' => $partners,
        ];
    }
}
