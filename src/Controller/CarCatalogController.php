<?php

namespace App\Controller;

use App\Service\CarCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class CarCatalogController extends AbstractController
{
    #[Route('/cars/catalog/model', name: 'app_car_catalog_model', methods: ['POST'])]
    public function create(Request $request, CarCatalog $catalog): JsonResponse
    {
        $data = $request->request->all();
        $token = $data['_token'] ?? null;
        if (!is_string($token) || !$this->isCsrfTokenValid('car-catalog-model', $token)) {
            return $this->json(['error' => 'csrf'], 403);
        }

        $brand = $data['brand'] ?? null;
        $model = $data['model'] ?? null;
        if (!is_string($brand) || !is_string($model)) {
            return $this->json(['error' => 'invalid'], 422);
        }

        try {
            $entry = $catalog->findOrCreate($brand, $model);
        } catch (\InvalidArgumentException) {
            return $this->json(['error' => 'invalid'], 422);
        }

        return $this->json([
            'id' => $entry->getId(),
            'brand' => $entry->getBrand()?->getName(),
            'label' => $entry->getDisplayName(),
        ]);
    }
}
