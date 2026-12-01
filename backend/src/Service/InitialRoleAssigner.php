<?php
namespace App\Service;

use App\Entity\Utilisateur;
use App\Repository\RoleRepository;
use App\Repository\UtilisateurRepository;

class InitialRoleAssigner {
    public function __construct(
        private UtilisateurRepository $utilisateurRepository,
        private RoleRepository $roleRepository,
    ) {}

    public function assign(Utilisateur $utilisateur): void
    {
        $code = $this->utilisateurRepository->count([]) === 0 ? 'ROLE_ADMIN' : 'ROLE_ABONNE';
        $utilisateur->setRole($this->roleRepository->findOneBy(['code' => $code]));
    }
}