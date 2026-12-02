<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Seule classe qui lit et écrit les fichiers des médias sur le disque.
 */
class MediaStorage
{
    public function __construct(
        #[Autowire('%app.media_directory%')]
        private string $mediaDirectory,
    ) {
    }

    /**
     * Déplace le fichier envoyé dans le dossier des médias sous un nom aléatoire
     * (jamais le nom donné par l'utilisateur) et renvoie ce nom.
     */
    public function store(UploadedFile $file): string
    {
        $extension = $file->guessExtension();
        if ($extension === null) {
            throw new \RuntimeException("Impossible de déterminer l'extension du fichier.");
        }

        $nom = bin2hex(random_bytes(16)) . '.' . $extension;
        $file->move($this->mediaDirectory, $nom);

        return $nom;
    }

    public function remove(string $nomFichier): void
    {
        $chemin = $this->mediaDirectory . '/' . basename($nomFichier);

        if (is_file($chemin)) {
            unlink($chemin);
        }
    }

    public function getPublicUrl(string $nomFichier): string
    {
        return '/uploads/medias/' . $nomFichier;
    }
}
