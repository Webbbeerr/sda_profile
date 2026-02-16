<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Backend proxy for Philippine location data (PSGC).
 *
 * The front-end now calls the free public PSGC API directly:
 *   https://psgc.gitlab.io/api/
 *
 * This controller is kept as a server-side fallback and for any
 * future use (e.g. validation, search, autocomplete).
 */
#[Route('/api/location', name: 'api_location_')]
#[IsGranted('ROLE_ADMIN')]
final class LocationController extends AbstractController
{
    private const PSGC_API = 'https://psgc.gitlab.io/api';

    private function fetchPsgc(string $path): array
    {
        $url = self::PSGC_API . $path;
        $json = @file_get_contents($url);
        if ($json === false) {
            return [];
        }
        return json_decode($json, true) ?: [];
    }

    #[Route('/regions', name: 'regions', methods: ['GET'])]
    public function regions(): JsonResponse
    {
        $data = $this->fetchPsgc('/regions/');
        $result = array_map(fn(array $r) => ['code' => $r['code'], 'name' => $r['name']], $data);
        usort($result, fn($a, $b) => $a['name'] <=> $b['name']);

        return $this->json($result);
    }

    #[Route('/provinces', name: 'provinces', methods: ['GET'])]
    public function provinces(Request $request): JsonResponse
    {
        $regionCode = $request->query->get('region', '');
        if (!$regionCode) {
            return $this->json([]);
        }

        $data = $this->fetchPsgc('/regions/' . $regionCode . '/provinces/');
        $result = array_map(fn(array $p) => ['code' => $p['code'], 'name' => $p['name']], $data);
        usort($result, fn($a, $b) => $a['name'] <=> $b['name']);

        return $this->json($result);
    }

    #[Route('/municipalities', name: 'municipalities', methods: ['GET'])]
    public function municipalities(Request $request): JsonResponse
    {
        $provinceCode = $request->query->get('province', '');
        if (!$provinceCode) {
            return $this->json([]);
        }

        $data = $this->fetchPsgc('/provinces/' . $provinceCode . '/cities-municipalities/');
        $result = array_map(fn(array $m) => ['code' => $m['code'], 'name' => $m['name']], $data);
        usort($result, fn($a, $b) => $a['name'] <=> $b['name']);

        return $this->json($result);
    }

    #[Route('/barangays', name: 'barangays', methods: ['GET'])]
    public function barangays(Request $request): JsonResponse
    {
        $municipalityCode = $request->query->get('municipality', '');
        if (!$municipalityCode) {
            return $this->json([]);
        }

        $data = $this->fetchPsgc('/cities-municipalities/' . $municipalityCode . '/barangays/');
        $result = array_map(fn(array $b) => ['code' => $b['code'], 'name' => $b['name']], $data);
        usort($result, fn($a, $b) => $a['name'] <=> $b['name']);

        return $this->json($result);
    }
}
