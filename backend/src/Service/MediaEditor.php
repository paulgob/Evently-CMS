<?php

namespace App\Service;

use App\Entity\Media;
use App\Exception\MediaInvalideException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Modification des métadonnées d'un média et suppression (base + fichier).
 */
class MediaEditor
{
    public function __construct(
        private MediaStorage $storage,
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * Met à jour uniquement les champs présents dans $data (texteAlternatif, titre).
     *
     * @param array<string, mixed> $data
     *
     * @throws MediaInvalideException si une valeur est invalide
     */
    public function update(Media $media, array $data): Media
    {
        if (array_key_exists('texteAlternatif', $data)) {
            $media->setTexteAlternatif($this->toNullableString($data['texteAlternatif'], 'texteAlternatif') ?? '');
        }

        if (array_key_exists('titre', $data)) {
            $titre = $this->toNullableString($data['titre'], 'titre');
            $media->setTitre($titre === '' ? null : $titre);
        }

        $violations = $this->validator->validate($media);
        if (count($violations) > 0) {
            throw MediaInvalideException::fromViolations($violations, 'media');
        }

        $this->entityManager->flush();

        return $media;
    }

    public function delete(Media $media): void
    {
        $nomFichier = $media->getNomFichier();

        $this->entityManager->remove($media);
        $this->entityManager->flush();

        // Le fichier n'est supprimé qu'une fois la ligne retirée de la base.
        $this->storage->remove($nomFichier);
    }

    private function toNullableString(mixed $value, string $champ): ?string
    {
        if ($value !== null && !is_string($value)) {
            throw new MediaInvalideException([$champ => ['Doit être une chaîne de caractères.']]);
        }

        return $value;
    }
}
