<?php

namespace Nfse\Support;

class CpfCnpjFormatter
{
    public static function formatCpf(string $cpf): string
    {
        $cpf = preg_replace('/\D/', '', $cpf);

        return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf);
    }

    /** Aceita CNPJ alfanumérico: letras só nas 12 primeiras posições, dígitos verificadores numéricos. */
    public static function formatCnpj(string $cnpj): string
    {
        $cnpj = self::unformat($cnpj);

        return preg_replace('/([0-9A-Z]{2})([0-9A-Z]{3})([0-9A-Z]{3})([0-9A-Z]{4})(\d{2})/', '$1.$2.$3/$4-$5', $cnpj);
    }

    /** Remove a máscara preservando as letras do CNPJ alfanumérico (normalizadas em maiúsculas). */
    public static function unformat(string $value): string
    {
        return preg_replace('/[^0-9A-Z]/', '', strtoupper($value));
    }

    public static function formatCep(string $cep): string
    {
        $cep = preg_replace('/\D/', '', $cep);

        return preg_replace('/(\d{5})(\d{3})/', '$1-$2', $cep);
    }
}
