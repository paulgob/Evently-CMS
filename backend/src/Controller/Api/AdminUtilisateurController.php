<?php

namespace App\Controller\Api;

use App\Entity\Role;
use App\Entity\Utilisateur;
use App\Exception\RoleChangeNotAllowedException;
use App\Repository\RoleRepository;
use App\Repository\UtilisateurRepository;
use App\Service\UserRoleUpdater;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * API de gestion des rôles, consommée par le composant React RoleForm.
 */
#[Route('/api/admin', name: 'api_admin_')]
#[IsGranted('ROLE_ADMIN')]
final class AdminUtilisateurController extends AbstractController
{
    #[Route('/utilisateurs', name: 'utilisateurs', methods: ['GET'])]
    public function utilisateurs(UtilisateurRepository $utilisateurRepository, #[CurrentUser] Utilisateur $currentUser): JsonResponse
    {
        $utilisateurs = $utilisateurRepository->findBy([], ['pseudo' => 'ASC']);

        return $this->json(array_map(
            fn (Utilisateur $utilisateur) => $this->normalizeUtilisateur($utilisateur, $currentUser),
            $utilisateurs,
        ));
    }

    #[Route('/roles', name: 'roles', methods: ['GET'])]
    public function roles(RoleRepository $roleRepository): JsonResponse
    {
        return $this->json(array_map(
            fn (Role $role) => $this->normalizeRole($role),
            $roleRepository->findBy([], ['id' => 'ASC']),
        ));
    }

    #[Route('/utilisateurs/{id}/role', name: 'utilisateur_role', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function updateRole(
        int $id,
        Request $request,
        UtilisateurRepository $utilisateurRepository,
        RoleRepository $roleRepository,
        ValidatorInterface $validator,
        UserRoleUpdater $userRoleUpdater,
        #[CurrentUser] Utilisateur $currentUser,
    ): JsonResponse {
        try {
            $data = $request->toArray();
        } catch (JsonException) {
            return $this->error('Le corps de la requête doit être un objet JSON.', Response::HTTP_BAD_REQUEST);
        }

        $violations = $validator->validate($data, new Assert\Collection(
            fields: [
                'roleId' => [
                    new Assert\NotNull(message: 'Le champ roleId est obligatoire.'),
                    new Assert\Type(type: 'integer', message: 'Le champ roleId doit être un entier.'),
                ],
            ],
            extraFieldsMessage: "Le champ {{ field }} n'est pas attendu.",
            missingFieldsMessage: 'Le champ {{ field }} est obligatoire.',
        ));
        if (\count($violations) > 0) {
            return $this->error((string) $violations[0]->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        $utilisateur = $utilisateurRepository->find($id);
        if (null === $utilisateur) {
            return $this->error('Utilisateur introuvable.', Response::HTTP_NOT_FOUND);
        }

        $role = $roleRepository->find($data['roleId']);
        if (null === $role) {
            return $this->error('Rôle introuvable.', Response::HTTP_NOT_FOUND);
        }

        try {
            $userRoleUpdater->update($utilisateur, $role, $currentUser);
        } catch (RoleChangeNotAllowedException $exception) {
            return $this->error($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json($this->normalizeUtilisateur($utilisateur, $currentUser));
    }

    /**
     * @return array{id: ?int, email: ?string, pseudo: ?string, role: array<string, mixed>, isCurrentUser: bool}
     */
    private function normalizeUtilisateur(Utilisateur $utilisateur, Utilisateur $currentUser): array
    {
        return [
            'id' => $utilisateur->getId(),
            'email' => $utilisateur->getEmail(),
            'pseudo' => $utilisateur->getPseudo(),
            'role' => $this->normalizeRole($utilisateur->getRole()),
            'isCurrentUser' => $utilisateur->getId() === $currentUser->getId(),
        ];
    }

    /**
     * @return array{id: ?int, code: ?string, libelle: ?string}
     */
    private function normalizeRole(Role $role): array
    {
        return [
            'id' => $role->getId(),
            'code' => $role->getCode(),
            'libelle' => $role->getLibelle(),
        ];
    }

    private function error(string $message, int $status): JsonResponse
    {
        return $this->json(['error' => $message], $status);
    }
}
