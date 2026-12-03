<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authorization\AccessDeniedHandlerInterface;

/**
 * Utilisateur connecté sans le rôle requis : 403 JSON pour l'API.
 * Hors API, renvoie null pour laisser Symfony afficher sa page d'erreur habituelle.
 */
final class ApiAccessDeniedHandler implements AccessDeniedHandlerInterface
{
    public function handle(Request $request, AccessDeniedException $accessDeniedException): ?Response
    {
        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return null;
        }

        return new JsonResponse(['error' => "Vous n'avez pas les droits nécessaires."], Response::HTTP_FORBIDDEN);
    }
}
