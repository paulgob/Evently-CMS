<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\JsonException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\InitialRoleAssigner;

class RegistrationController extends AbstractController
{
    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, InitialRoleAssigner $roleAssigner): JsonResponse
    {
     try {
            $data = $request->toArray();
        } catch (JsonException) {
            return $this->json(['error' => 'Requête JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $user = new Utilisateur();
        $form = $this->createForm(RegistrationFormType::class, $user, [
            'csrf_protection' => false,
        ]);
        $form->submit($data);

        if ($form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            $user->setMotDePasse($userPasswordHasher->hashPassword($user, $plainPassword));
            $roleAssigner->assign($user);

            $entityManager->persist($user);
            $entityManager->flush();

            return $this->json(['message' => 'Compte créé.'], Response::HTTP_CREATED);
        }

        return $this->json(['message' => 'Erreur lors de la création du compte.'], Response::HTTP_BAD_REQUEST);
    }
}
