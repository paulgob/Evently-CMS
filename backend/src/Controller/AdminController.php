<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AdminController extends AbstractController
{
    #[Route('/admin/roles', name: 'app_admin_roles')]
    #[IsGranted('ROLE_ADMIN')]
    public function roles(): RedirectResponse
    {
        return $this->redirect($this->$_ENV['FRONTEND_URL'].'/admin/roles');
    }
}