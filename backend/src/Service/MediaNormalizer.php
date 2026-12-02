<?php

namespace App\Service;

use App\Entity\Media;

/**
 * Transforme un Media en tableau prêt à être renvoyé en JSON par l'API.
 */
class MediaNormalizer
{
    public function __construct(private MediaStorage $storage)
    {
    }

    /** @return array<string, mixed> */
    public function normalize(Media $media): array
    {
        return [
            'id' => $media->getId(),
            'url' => $this->storage->getPublicUrl($media->getNomFichier()),
            'nomOriginal' => $media->getNomOriginal(),
            'typeMime' => $media->getTypeMime(),
            'taille' => $media->getTaille(),
            'largeur' => $media->getLargeur(),
            'hauteur' => $media->getHauteur(),
            'texteAlternatif' => $media->getTexteAlternatif(),
            'titre' => $media->getTitre(),
            'dateAjout' => $media->getDateAjout()?->format(\DATE_ATOM),
        ];
    }
}
