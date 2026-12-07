<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * Intercepte l'événement de déconnexion pour renvoyer une réponse JSON.
 */
#[AsEventListener(event: LogoutEvent::class)]
class LogoutListener
{
    public function onLogout(LogoutEvent $event): void
    {
        $response = new JsonResponse(['message' => 'Déconnexion réussie.'], JsonResponse::HTTP_OK);
        $event->setResponse($response);
    }
}