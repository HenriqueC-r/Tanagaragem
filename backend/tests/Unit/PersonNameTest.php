<?php

namespace Tests\Unit;

use App\Support\PersonName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PersonNameTest extends TestCase
{
    public function test_normalize_removes_accents_numbers_and_punctuation(): void
    {
        $this->assertSame('JOAO DA SILVA NETO', PersonName::normalize('68.376.429 João da  Silva-Neto'));
    }

    public function test_normalize_handles_accents_typed_as_separate_marks(): void
    {
        // "e" + sinal de acento agudo separado, como alguns teclados e sistemas enviam.
        $this->assertSame('JOSE SILVA', PersonName::normalize("Jose\u{0301} Silva"));
    }

    public function test_significant_words_ignore_particles_and_loose_initials(): void
    {
        $this->assertSame(
            ['MARIA', 'DORES', 'SILVA'],
            PersonName::significantWords('Maria das Dores P. Silva'),
        );
    }

    #[DataProvider('sameNames')]
    public function test_names_of_the_same_person_match(string $a, string $b): void
    {
        $this->assertTrue(PersonName::matches($a, $b));
        $this->assertTrue(PersonName::matches($b, $a));
    }

    #[DataProvider('differentNames')]
    public function test_names_of_different_people_do_not_match(string $a, string $b): void
    {
        $this->assertFalse(PersonName::matches($a, $b));
        $this->assertFalse(PersonName::matches($b, $a));
    }

    public static function sameNames(): array
    {
        return [
            'idênticos' => ['Caio Henrique Nogueira Ramos', 'CAIO HENRIQUE NOGUEIRA RAMOS'],
            'prefixo numérico da razão social do MEI' => ['Caio Ramos', '68.376.429 CAIO HENRIQUE NOGUEIRA RAMOS'],
            'nome do meio omitido' => ['João Pereira', 'JOAO CARLOS PEREIRA'],
            'partícula omitida' => ['Maria das Dores Silva', 'MARIA DORES SILVA'],
            'maiúsculas e minúsculas' => ['maria dores silva', 'Maria Dores Silva'],
            'inicial solta no meio' => ['João P. Pereira', 'JOAO PAULO PEREIRA'],
        ];
    }

    public static function differentNames(): array
    {
        return [
            'só o nome do meio e o último' => ['Henrique Nogueira', 'CAIO HENRIQUE NOGUEIRA RAMOS'],
            'primeiro igual, último diferente' => ['Caio Henrique', 'CAIO HENRIQUE NOGUEIRA RAMOS'],
            'nome do meio trocado' => ['Caio Pedro Ramos', 'CAIO HENRIQUE NOGUEIRA RAMOS'],
            'uma palavra só' => ['Caio', 'CAIO HENRIQUE NOGUEIRA RAMOS'],
            'só partículas' => ['da de', 'DA DE'],
            'nome de empresa, começo igual' => ['Auto Dourados', 'AUTO DOURADOS COMERCIO DE VEICULOS LTDA'],
            'palavras genéricas da razão social' => ['Comercio Veiculos', 'AUTO DOURADOS COMERCIO DE VEICULOS LTDA'],
            'vazio' => ['', 'CAIO RAMOS'],
        ];
    }
}
