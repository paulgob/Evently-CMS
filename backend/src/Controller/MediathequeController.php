<?php

namespace App\Controller;

use App\Entity\Media;
use App\Entity\Utilisateur;
use App\Exception\MediaInvalideException;
use App\Repository\MediaRepository;
use App\Service\MediaEditor;
use App\Service\MediaNormalizer;
use App\Service\MediaUploader;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pages HTML de la médiathèque (back-office), accès réservé aux auteurs et admins.
 * Elles réutilisent les mêmes services que l'API (MediaUploader, MediaEditor).
 */
#[Route('/mediatheque')]
final class MediathequeController extends AbstractController
{
    private const PER_PAGE = 24;

    public function __construct(
        private MediaRepository $repository,
        private MediaNormalizer $normalizer,
    ) {
    }

    #[Route('', name: 'app_mediatheque', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $result = $this->repository->findPaginated(null, $page, self::PER_PAGE);

        return $this->render('mediatheque/index.html.twig', [
            'medias' => array_map($this->normalizer->normalize(...), $result['items']),
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'total' => $result['total'],
        ]);
    }

    #[Route('/ajouter', name: 'app_mediatheque_upload', methods: ['POST'])]
    public function upload(Request $request, MediaUploader $uploader): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('media_upload', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, réessayez.');

            return $this->redirectToRoute('app_mediatheque');
        }

        $file = $request->files->get('fichier');
        if (!$file instanceof UploadedFile) {
            $this->addFlash('error', 'Le fichier est obligatoire.');

            return $this->redirectToRoute('app_mediatheque');
        }

        /** @var Utilisateur|null $auteur */
        $auteur = $this->getUser();

        try {
            $result = $uploader->upload(
                $file,
                $request->request->getString('texteAlternatif'),
                $request->request->getString('titre') ?: null,
                $auteur,
            );
            $this->addFlash('success', $result->created
                ? 'Média ajouté.'
                : 'Ce fichier existait déjà : le média existant est réutilisé.');
        } catch (MediaInvalideException $e) {
            $this->addErrorFlashes($e);
        }

        return $this->redirectToRoute('app_mediatheque');
    }

    #[Route('/{id}/modifier', name: 'app_mediatheque_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, MediaEditor $editor): Response
    {
        $media = $this->findOr404($id);
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('media_edit_'.$id, $request->request->getString('_token'))) {
                $errors[] = 'Jeton de sécurité invalide, réessayez.';
            } else {
                try {
                    $editor->update($media, [
                        'texteAlternatif' => $request->request->getString('texteAlternatif'),
                        'titre' => $request->request->getString('titre'),
                    ]);
                    $this->addFlash('success', 'Média modifié.');

                    return $this->redirectToRoute('app_mediatheque');
                } catch (MediaInvalideException $e) {
                    $errors = array_merge(...array_values($e->getErrors()));
                }
            }
        }

        return $this->render('mediatheque/edit.html.twig', [
            'media' => $this->normalizer->normalize($media),
            'errors' => $errors,
        ]);
    }

    // TODO : refuser la suppression si le média est utilisé par un article, quand l'entité Article existera.
    #[Route('/{id}/supprimer', name: 'app_mediatheque_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, MediaEditor $editor): RedirectResponse
    {
        $media = $this->findOr404($id);

        if (!$this->isCsrfTokenValid('media_delete_'.$id, $request->request->getString('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, réessayez.');

            return $this->redirectToRoute('app_mediatheque');
        }

        $editor->delete($media);
        $this->addFlash('success', 'Média supprimé.');

        return $this->redirectToRoute('app_mediatheque');
    }

    private function findOr404(int $id): Media
    {
        return $this->repository->find($id) ?? throw $this->createNotFoundException('Média introuvable.');
    }

    private function addErrorFlashes(MediaInvalideException $e): void
    {
        foreach ($e->getErrors() as $messages) {
            foreach ($messages as $message) {
                $this->addFlash('error', $message);
            }
        }
    }
}
