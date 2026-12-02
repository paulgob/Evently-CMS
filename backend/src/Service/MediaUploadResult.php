<?php

namespace App\Service;

use App\Entity\Media;

/**
 * Résultat d'un envoi : le média, et s'il vient d'être créé (201) ou existait déjà (200).
 */
final class MediaUploadResult
{
    public function __construct(
        public readonly Media $media,
        public readonly bool $created,
    ) {
    }
}
