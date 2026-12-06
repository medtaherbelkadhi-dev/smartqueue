<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Ajoute des en-têtes de sécurité HTTP à chaque réponse.
 */
class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $headers = $event->getResponse()->headers;

        // Empêche le navigateur de deviner le type d'un fichier (ex. un script déguisé en image)
        $headers->set('X-Content-Type-Options', 'nosniff');

        // Empêche l'affichage du site dans une iframe d'un autre site (clickjacking)
        $headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Limite les informations envoyées aux autres sites via le Referer
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Désactive les fonctions du navigateur dont le site n'a pas besoin
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }
}