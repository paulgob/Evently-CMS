<?php

namespace App\Exception;

/**
 * Levée quand un média envoyé est refusé (fichier ou métadonnées invalides).
 */
class MediaInvalideException extends \RuntimeException
{
    /** @param array<string, string[]> $errors Messages d'erreur indexés par nom de champ */
    public function __construct(private array $errors)
    {
        parent::__construct('Média invalide.');
    }

    /** @return array<string, string[]> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
