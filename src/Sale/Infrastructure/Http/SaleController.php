<?php

declare(strict_types=1);

namespace App\Sale\Infrastructure\Http;

use App\Sale\Application\Port\SaleRepositoryInterface;
use App\Sale\Application\Port\StoreRepositoryInterface;
use App\Sale\Domain\Entity\Payment;
use App\Sale\Domain\Entity\PaymentMethod;
use App\Sale\Domain\Entity\Sale;
use App\Sale\Domain\Entity\SaleLine;
use App\Sale\Domain\Exception\SaleException;
use App\Shared\Domain\ValueObject\Money;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * API REST pour le workflow complet d'une vente.
 */
#[Route('/api/sales', name: 'api_sale_')]
final class SaleController extends AbstractController
{
    public function __construct(
        private readonly SaleRepositoryInterface $saleRepository,
        private readonly StoreRepositoryInterface $storeRepository
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $sales = $this->saleRepository->findAll();
        return $this->json([
            'data' => array_map(fn(Sale $s) => $this->serialize($s), $sales),
            'count' => count($sales),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $sale = $this->saleRepository->findById($id);
        if ($sale === null) {
            return $this->json(['error' => 'Sale not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json(['data' => $this->serialize($sale, true)]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['storeId'], $data['operatorCode'])) {
            return $this->json(['error' => 'Missing required fields: storeId, operatorCode'], Response::HTTP_BAD_REQUEST);
        }

        $store = $this->storeRepository->findById($data['storeId']);
        if ($store === null) {
            return $this->json(['error' => 'Store not found'], Response::HTTP_NOT_FOUND);
        }

        $receiptNumber = $this->saleRepository->generateReceiptNumber($store->getCode());
        $sale = Sale::create($store, $receiptNumber, $data['operatorCode']);
        $this->saleRepository->save($sale);

        return $this->json(['data' => $this->serialize($sale)], Response::HTTP_CREATED);
    }

    #[Route('/{id}/lines', name: 'add_line', methods: ['POST'])]
    public function addLine(int $id, Request $request): JsonResponse
    {
        $sale = $this->saleRepository->findById($id);
        if ($sale === null) {
            return $this->json(['error' => 'Sale not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        try {
            $line = SaleLine::create(
                lineNumber: $sale->getLines()->count() + 1,
                productSku: $data['productSku'] ?? '',
                productName: $data['productName'] ?? '',
                quantity: $data['quantity'] ?? 1,
                unitPriceHt: Money::fromFloat($data['unitPriceHt'] ?? 0, 'EUR'),
                taxRate: (float) ($data['taxRate'] ?? 20.0)
            );
            $sale->addLine($line);
            $this->saleRepository->save($sale);

            return $this->json(['data' => $this->serialize($sale, true)]);
        } catch (SaleException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}/finalize', name: 'finalize', methods: ['POST'])]
    public function finalize(int $id): JsonResponse
    {
        $sale = $this->saleRepository->findById($id);
        if ($sale === null) {
            return $this->json(['error' => 'Sale not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $sale->finalize();
            $this->saleRepository->save($sale);
            return $this->json(['data' => $this->serialize($sale)]);
        } catch (SaleException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}/payments', name: 'add_payment', methods: ['POST'])]
    public function addPayment(int $id, Request $request): JsonResponse
    {
        $sale = $this->saleRepository->findById($id);
        if ($sale === null) {
            return $this->json(['error' => 'Sale not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        try {
            $method = PaymentMethod::from($data['method'] ?? 'cash');
            $payment = Payment::create(
                method: $method,
                amount: Money::fromFloat($data['amount'] ?? 0, 'EUR'),
                reference: $data['reference'] ?? null
            );
            $sale->addPayment($payment);
            $this->saleRepository->save($sale);

            return $this->json(['data' => $this->serialize($sale, true)]);
        } catch (SaleException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (\ValueError $e) {
            return $this->json(['error' => 'Invalid payment method. Allowed: cash, card, gift_card, payment_link'], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}/certify', name: 'certify', methods: ['POST'])]
    public function certify(int $id): JsonResponse
    {
        $sale = $this->saleRepository->findById($id);
        if ($sale === null) {
            return $this->json(['error' => 'Sale not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $sale->certify();
            $this->saleRepository->save($sale);
            return $this->json(['data' => $this->serialize($sale)]);
        } catch (SaleException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'])]
    public function cancel(int $id): JsonResponse
    {
        $sale = $this->saleRepository->findById($id);
        if ($sale === null) {
            return $this->json(['error' => 'Sale not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $sale->cancel();
            $this->saleRepository->save($sale);
            return $this->json(['data' => $this->serialize($sale)]);
        } catch (SaleException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    private function serialize(Sale $sale, bool $details = false): array
    {
        $data = [
            'id' => $sale->getId(),
            'receiptNumber' => $sale->getReceiptNumber(),
            'status' => $sale->getStatus()->value,
            'statusLabel' => $sale->getStatus()->label(),
            'storeId' => $sale->getStore()->getId(),
            'storeCode' => $sale->getStore()->getCode(),
            'operatorCode' => $sale->getOperatorCode(),
            'totalHt' => $sale->getTotalHt()->toFloat(),
            'totalTax' => $sale->getTotalTax()->toFloat(),
            'totalTtc' => $sale->getTotalTtc()->toFloat(),
            'totalPaid' => $sale->getTotalPaid()->toFloat(),
            'remainingAmount' => $sale->getRemainingAmount()->toFloat(),
            'isFullyPaid' => $sale->isFullyPaid(),
            'createdAt' => $sale->getCreatedAt()->format('c'),
            'certifiedAt' => $sale->getCertifiedAt()?->format('c'),
        ];

        if ($details) {
            $data['lines'] = array_map(fn(SaleLine $l) => [
                'id' => $l->getId(),
                'lineNumber' => $l->getLineNumber(),
                'productSku' => $l->getProductSku(),
                'productName' => $l->getProductName(),
                'quantity' => $l->getQuantity(),
                'unitPriceHt' => $l->getUnitPriceHt()->toFloat(),
                'taxRate' => $l->getTaxRate(),
                'totalHt' => $l->getTotalHt()->toFloat(),
                'totalTtc' => $l->getTotalTtc()->toFloat(),
            ], $sale->getLines()->toArray());

            $data['payments'] = array_map(fn(Payment $p) => [
                'id' => $p->getId(),
                'method' => $p->getMethod()->value,
                'methodLabel' => $p->getMethod()->label(),
                'amount' => $p->getAmount()->toFloat(),
                'reference' => $p->getReference(),
                'paidAt' => $p->getPaidAt()->format('c'),
            ], $sale->getPayments()->toArray());
        }

        return $data;
    }
}
