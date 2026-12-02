<?php

namespace App\Controller\Api;

use App\Entity\Utilisateur;
use App\Exception\MediaInvalideException;
use App\Repository\MediaRepository;
use App\Service\MediaEditor;
use App\Service\MediaNormalizer;
use App\Service\MediaUploader;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * API de la médiathèque.
 *
 * Routes publiques pour l'instant : l'authentification de l'API reste à définir.
 * Erreurs : { "error": "..." } (404, 400) ou { "errors": { "champ": ["..."] } } (422).
 */
#[Route('/api/medias')]
final class MediaController extends AbstractController
{
    public function __construct(
        private MediaRepository $repository,
        private MediaNormalizer $normalizer,
    ) {
    }

    #[Route('', name: 'api_media_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $type = $request->query->getString('type') ?: null;

        $result = $this->repository->findPaginated($type, $page);

        return $this->json([
            'items' => array_map($this->normalizer->normalize(...), $result['items']),
            'total' => $result['total'],
            'page' => $page,
        ]);
    }

    #[Route('/{id}', name: 'api_media_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $media = $this->repository->find($id);
        if ($media === null) {
            return $this->notFound();
        }

        return $this->json($this->normalizer->normalize($media));
    }

    #[Route('', name: 'api_media_upload', methods: ['POST'])]
    public function upload(Request $request, MediaUploader $uploader): JsonResponse
    {
        $file = $request->files->get('fichier');
        if (!$file instanceof UploadedFile) {
            return $this->json(['errors' => ['fichier' => ['Le fichier est obligatoire.']]], Response::HTTP_UNPROCESSABLE_ENTITY);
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
        } catch (MediaInvalideException $e) {
            return $this->json(['errors' => $e->getErrors()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // 201 si le média vient d'être créé, 200 si un fichier identique existait déjà.
        return $this->json(
            $this->normalizer->normalize($result->media),
            $result->created ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    #[Route('/{id}', name: 'api_media_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function update(int $id, Request $request, MediaEditor $editor): JsonResponse
    {
        $media = $this->repository->find($id);
        if ($media === null) {
            return $this->notFound();
        }

        try {
            $data = $request->toArray();
        } catch (JsonException) {
            return $this->json(['error' => 'Corps JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $editor->update($media, $data);
        } catch (MediaInvalideException $e) {
            return $this->json(['errors' => $e->getErrors()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json($this->normalizer->normalize($media));
    }

    // TODO : renvoyer 409 si le média est utilisé par un article, quand l'entité Article existera.
    #[Route('/{id}', name: 'api_media_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id, MediaEditor $editor): Response
    {
        $media = $this->repository->find($id);
        if ($media === null) {
            return $this->notFound();
        }

        $editor->delete($media);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    private function notFound(): JsonResponse
    {
        return $this->json(['error' => 'Média introuvable.'], Response::HTTP_NOT_FOUND);
    }
}
