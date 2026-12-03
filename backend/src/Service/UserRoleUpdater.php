<?php

namespace App\Service;

use App\Entity\Role;
use App\Entity\Utilisateur;
use App\Exception\RoleChangeNotAllowedException;
use Doctrine\ORM\EntityManagerInterface;

final class UserRoleUpdater
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * Attribue un rôle à un utilisateur.
     * Un administrateur ne peut pas modifier son propre rôle : le site ne doit jamais se retrouver sans admin.
     *
     * @throws RoleChangeNotAllowedException
     */
    public function update(Utilisateur $target, Role $role, Utilisateur $currentUser): void
    {
        if ($target->getId() === $currentUser->getId()) {
            throw new RoleChangeNotAllowedException('Vous ne pouvez pas modifier votre propre rôle.');
        }

        $target->setRole($role);
        $this->entityManager->flush();
    }
}
