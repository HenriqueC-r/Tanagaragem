<?php

namespace App\Support;

/**
 * Comparação de nomes de pessoas (quem se cadastra x razão social ou sócios).
 *
 * Não depende do Laravel, para poder ser testada sozinha.
 */
class PersonName
{
    /** Partículas de nomes brasileiros: não ajudam a identificar ninguém. */
    private const PARTICLES = ['DA', 'DE', 'DO', 'DAS', 'DOS', 'E'];

    private const ACCENTS = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'ç' => 'c', 'Ç' => 'C', 'ñ' => 'n', 'Ñ' => 'N',
    ];

    /** Maiúsculas, sem acento, sem números e sem pontuação. */
    public static function normalize(string $name): string
    {
        // Acentos "soltos" (letra + sinal combinante) viram a letra simples.
        $name = preg_replace('/\p{Mn}+/u', '', $name) ?? $name;
        $name = strtr($name, self::ACCENTS);
        $name = strtoupper($name);
        $name = preg_replace('/[^A-Z ]/', ' ', $name);

        return trim(preg_replace('/\s+/', ' ', $name));
    }

    /**
     * As palavras que identificam a pessoa: sem partículas ("da", "de"...) e sem
     * iniciais soltas ("P." em "João P. Silva").
     *
     * @return list<string>
     */
    public static function significantWords(string $name): array
    {
        $words = explode(' ', self::normalize($name));

        return array_values(array_filter(
            $words,
            fn (string $word) => strlen($word) >= 2 && ! in_array($word, self::PARTICLES, true),
        ));
    }

    /**
     * Os dois nomes são da mesma pessoa?
     *
     * - ambos precisam ter pelo menos duas palavras que identificam;
     * - o primeiro e o último nome precisam ser iguais;
     * - os nomes do meio que aparecem num lado precisam existir no outro
     *   (omitir o nome do meio pode; trocar por outro, não).
     *
     * Isto filtra enganos e tentativas ao acaso. NÃO prova identidade: o nome de
     * quem é titular de um CNPJ é público.
     */
    public static function matches(string $first, string $second): bool
    {
        $a = self::significantWords($first);
        $b = self::significantWords($second);

        if (count($a) < 2 || count($b) < 2) {
            return false;
        }

        if ($a[0] !== $b[0] || end($a) !== end($b)) {
            return false;
        }

        [$shorter, $longer] = count($a) <= count($b) ? [$a, $b] : [$b, $a];

        return array_diff($shorter, $longer) === [];
    }
}
