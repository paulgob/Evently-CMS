<?php

namespace App\Exception;

use Symfony\Component\Validator\ConstraintViolationListInterface;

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

    /**
     * Construit l'exception à partir des violations du Validator.
     * Une violation sans champ (ex. : erreur sur le fichier) est rangée sous $champParDefaut.
     */
    public static function fromViolations(ConstraintViolationListInterface $violations, string $champParDefaut): self
    {
        $errors = [];

        foreach ($violations as $violation) {
            $champ = $violation->getPropertyPath() ?: $champParDefaut;
            $errors[$champ][] = (string) $violation->getMessage();
        }

        return new self($errors);
    }

    /** @return array<string, string[]> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
