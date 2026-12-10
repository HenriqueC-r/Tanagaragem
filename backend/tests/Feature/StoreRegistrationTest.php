<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Cadastro de loja: quando a aprovação automática acontece e quando a conta fica pendente.
 * A consulta de CNPJ (BrasilAPI) é simulada: nenhum teste faz chamada de rede de verdade.
 */
class StoreRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const CNPJ = '11222333000181';

    private const CNPJ_ALPHANUMERIC = '12ABC34501DE35';

    // CPF 390.533.447-05: os dígitos do meio, que a Receita publica, são 533447.
    private const CPF = '39053344705';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        Http::preventStrayRequests();
    }

    public function test_individual_company_owner_with_the_same_name_is_approved(): void
    {
        $this->fakeCompany($this->mei('11.222.333 JOAO CARLOS PEREIRA'));

        $this->registerStore(['name' => 'João Carlos Pereira'])
            ->assertCreated()
            ->assertJsonPath('store_status', 'approved');

        $user = User::where('email', 'loja@example.com')->firstOrFail();

        $this->assertNotNull($user->cnpj_verified_at);
        $this->assertSame(5, $user->vehicleLimit());
    }

    public function test_individual_company_owner_may_omit_the_middle_name(): void
    {
        $this->fakeCompany($this->mei('11.222.333 JOAO CARLOS PEREIRA'));

        $this->registerStore(['name' => 'João Pereira'])
            ->assertCreated()
            ->assertJsonPath('store_status', 'approved');
    }

    public function test_two_words_taken_from_an_individual_company_name_do_not_approve(): void
    {
        $this->fakeCompany($this->mei('11.222.333 JOAO CARLOS PEREIRA'));

        // Palavras reais da razão social, mas não são o primeiro e o último nome.
        $this->registerStore(['name' => 'Carlos Pereira'])
            ->assertCreated()
            ->assertJsonPath('store_status', 'pending');

        $user = User::where('email', 'loja@example.com')->firstOrFail();

        $this->assertNull($user->cnpj_verified_at);
        $this->assertSame(0, $user->vehicleLimit());
    }

    public function test_company_name_of_a_regular_company_never_approves(): void
    {
        $this->fakeCompany($this->company([], 'AUTO DOURADOS COMERCIO DE VEICULOS LTDA'));

        // O ataque do relatório: palavras do nome público da empresa.
        $this->registerStore(['name' => 'Auto Dourados'])
            ->assertCreated()
            ->assertJsonPath('store_status', 'pending');
    }

    public function test_partner_with_same_name_and_same_cpf_digits_is_approved(): void
    {
        $this->fakeCompany($this->company([$this->partner('MARIA DAS DORES SILVA', '***533447**')]));

        $this->registerStore(['name' => 'Maria das Dores Silva'])
            ->assertCreated()
            ->assertJsonPath('store_status', 'approved');
    }

    public function test_partner_name_with_different_cpf_digits_stays_pending(): void
    {
        $this->fakeCompany($this->company([$this->partner('MARIA DAS DORES SILVA', '***111222**')]));

        $this->registerStore(['name' => 'Maria das Dores Silva'])
            ->assertCreated()
            ->assertJsonPath('store_status', 'pending');
    }

    public function test_partner_that_is_a_company_is_ignored(): void
    {
        // identificador_de_socio 1 = pessoa jurídica.
        $this->fakeCompany($this->company([$this->partner('MARIA DAS DORES SILVA', '***533447**', 1)]));

        $this->registerStore(['name' => 'Maria das Dores Silva'])
            ->assertCreated()
            ->assertJsonPath('store_status', 'pending');
    }

    public function test_inactive_company_is_rejected(): void
    {
        $this->fakeCompany($this->mei('11.222.333 JOAO CARLOS PEREIRA', ['descricao_situacao_cadastral' => 'BAIXADA']));

        $this->registerStore(['name' => 'João Carlos Pereira'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cnpj']);

        $this->assertDatabaseMissing('users', ['email' => 'loja@example.com']);
    }

    public function test_unknown_numeric_cnpj_is_rejected(): void
    {
        Http::fake(['brasilapi.com.br/*' => Http::response(['message' => 'CNPJ não encontrado'], 404)]);

        $this->registerStore()
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cnpj']);
    }

    public function test_unknown_alphanumeric_cnpj_stays_pending_instead_of_being_rejected(): void
    {
        // A consulta pode ainda não reconhecer o formato novo (com letras).
        Http::fake(['brasilapi.com.br/*' => Http::response(['message' => 'não encontrado'], 404)]);

        $this->registerStore(['cnpj' => self::CNPJ_ALPHANUMERIC])
            ->assertCreated()
            ->assertJsonPath('store_status', 'pending');
    }

    public function test_lookup_outage_leaves_the_store_pending_instead_of_rejecting(): void
    {
        Http::fake(['brasilapi.com.br/*' => Http::response(['message' => 'erro'], 500)]);

        $this->registerStore()
            ->assertCreated()
            ->assertJsonPath('store_status', 'pending');
    }

    public function test_person_account_does_not_consult_the_cnpj_service(): void
    {
        Http::fake();

        $this->postJson('/api/register', [
            'name' => 'João Carlos Pereira',
            'email' => 'pessoa@example.com',
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
            'type' => 'person',
            'cpf' => self::CPF,
            'phone' => '67999990000',
            'city' => 'Bonito',
            'state' => 'MS',
        ])->assertCreated();

        Http::assertNothingSent();
    }

    // ----- apoio -----

    private function registerStore(array $overrides = []): TestResponse
    {
        return $this->postJson('/api/register', array_merge([
            'name' => 'João Carlos Pereira',
            'email' => 'loja@example.com',
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
            'type' => 'store',
            'cpf' => self::CPF,
            'phone' => '67999990000',
            'city' => 'Bonito',
            'state' => 'MS',
            'company_name' => 'Loja Teste',
            'cnpj' => self::CNPJ,
        ], $overrides));
    }

    private function fakeCompany(array $body): void
    {
        Http::fake(['brasilapi.com.br/*' => Http::response($body, 200)]);
    }

    /** Resposta da BrasilAPI para um MEI (razão social = nome do titular). */
    private function mei(string $legalName, array $overrides = []): array
    {
        return array_merge([
            'razao_social' => $legalName,
            'descricao_situacao_cadastral' => 'ATIVA',
            'opcao_pelo_mei' => true,
            'natureza_juridica' => 'Empresário (Individual)',
            'cnae_fiscal_descricao' => 'Comércio a varejo de automóveis',
            'qsa' => [],
        ], $overrides);
    }

    /** Resposta da BrasilAPI para uma empresa comum (LTDA) com os sócios informados. */
    private function company(array $partners, string $legalName = 'AUTO DOURADOS COMERCIO DE VEICULOS LTDA'): array
    {
        return [
            'razao_social' => $legalName,
            'descricao_situacao_cadastral' => 'ATIVA',
            'opcao_pelo_mei' => false,
            'natureza_juridica' => 'Sociedade Empresária Limitada',
            'cnae_fiscal_descricao' => 'Comércio a varejo de automóveis',
            'qsa' => $partners,
        ];
    }

    private function partner(string $name, string $maskedCpf, int $kind = 2): array
    {
        return [
            'identificador_de_socio' => $kind,
            'nome_socio' => $name,
            'cnpj_cpf_do_socio' => $maskedCpf,
        ];
    }
}
