<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Adds security-related HTTP headers to every response.
 *
 * These headers protect against clickjacking, MIME-type sniffing,
 * XSS attacks, and enforce HTTPS via HSTS in production.
 */
final class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly string $appEnv,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => ['onKernelResponse', -10],
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();
        $headers = $response->headers;

        // Prevent the page from being embedded in an iframe (clickjacking protection)
        $headers->set('X-Frame-Options', 'DENY');

        // Prevent MIME-type sniffing
        $headers->set('X-Content-Type-Options', 'nosniff');

        // Control referrer information sent with requests
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Restrict browser features/APIs the app doesn't need
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // Content Security Policy — adjust directives as your front-end grows
        $headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline'",   // unsafe-inline needed for Twig inline styles; tighten with nonces later
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self' https://psgc.gitlab.io",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]));

        // Enforce HTTPS in production via HSTS (1 year, include subdomains, preload-ready)
        if ($this->appEnv === 'prod') {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }
    }
}
