<?php

namespace App\Service;

use App\Entity\Media;
use App\Entity\Utilisateur;
use App\Exception\MediaInvalideException;
use App\Repository\MediaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Valide un fichier envoyé, évite les doublons (même empreinte) et crée le Media.
 */
class MediaUploader
{
    // Pour accepter un nouveau format, il suffit de l'ajouter ici.
    public const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    // Doit rester <= upload_max_filesize de PHP (2M par défaut).
    public const MAX_SIZE = '2M';

    public function __construct(
        private MediaStorage $storage,
        private MediaRepository $repository,
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @throws MediaInvalideException si le fichier ou les métadonnées sont invalides
     */
    public function upload(UploadedFile $file, ?string $texteAlternatif, ?string $titre, ?Utilisateur $auteur): MediaUploadResult
    {
        // 1. Le fichier est-il autorisé ? (type vérifié sur le contenu réel, pas sur l'extension)
        $violations = $this->validator->validate($file, new Assert\File(
            maxSize: self::MAX_SIZE,
            mimeTypes: self::ALLOWED_MIME_TYPES,
            maxSizeMessage: 'Le fichier est trop volumineux ({{ size }} {{ suffix }}). Taille maximale : {{ limit }} {{ suffix }}.',
            mimeTypesMessage: 'Format non autorisé (JPEG, PNG ou WebP uniquement).',
            uploadIniSizeErrorMessage: 'Le fichier dépasse la taille maximale autorisée ({{ limit }} {{ suffix }}).',
        ));
        if (count($violations) > 0) {
            throw new MediaInvalideException($this->violationsToArray($violations, 'fichier'));
        }

        // 2. Ce fichier existe-t-il déjà ? Si oui, on réutilise le média existant.
        $empreinte = hash_file('sha256', $file->getPathname());
        $existant = $this->repository->findOneByEmpreinte($empreinte);
        if ($existant !== null) {
            return new MediaUploadResult($existant, false);
        }

        // 3. Est-ce une vraie image ? (getimagesize lit les dimensions dans le contenu)
        $dimensions = @getimagesize($file->getPathname());
        if ($dimensions === false) {
            throw new MediaInvalideException(['fichier' => ["Ce fichier n'est pas une image valide."]]);
        }

        // 4. Infos du fichier, à lire AVANT le déplacement (le fichier temporaire disparaît ensuite)
        $nomOriginal = mb_substr($file->getClientOriginalName(), 0, 255);
        $typeMime = $file->getMimeType();
        $taille = $file->getSize();

        // 5. Écriture sur le disque, puis en base. En cas d'échec, on supprime le fichier écrit.
        $nomFichier = $this->storage->store($file);

        try {
            $media = (new Media())
                ->setNomOriginal($nomOriginal)
                ->setNomFichier($nomFichier)
                ->setTypeMime($typeMime)
                ->setTaille($taille)
                ->setLargeur($dimensions[0])
                ->setHauteur($dimensions[1])
                ->setTexteAlternatif($texteAlternatif ?? '')
                ->setTitre($titre)
                ->setEmpreinte($empreinte)
                ->setAuteur($auteur);

            $violations = $this->validator->validate($media);
            if (count($violations) > 0) {
                throw new MediaInvalideException($this->violationsToArray($violations, 'media'));
            }

            $this->entityManager->persist($media);
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            $this->storage->remove($nomFichier);

            throw $e;
        }

        return new MediaUploadResult($media, true);
    }

    /** @return array<string, string[]> */
    private function violationsToArray(ConstraintViolationListInterface $violations, string $champParDefaut): array
    {
        $errors = [];

        foreach ($violations as $violation) {
            $champ = $violation->getPropertyPath() ?: $champParDefaut;
            $errors[$champ][] = (string) $violation->getMessage();
        }

        return $errors;
    }
}
