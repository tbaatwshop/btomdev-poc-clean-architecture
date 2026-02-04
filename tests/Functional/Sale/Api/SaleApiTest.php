<?php

declare(strict_types=1);

namespace App\Tests\Functional\Sale\Api;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels : vérifie le workflow complet via les endpoints HTTP.
 * Simule les appels Postman en test automatisé.
 */
final class SaleApiTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        // Recréer le schéma pour chaque test
        $em = static::getContainer()->get('doctrine')->getManager();
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function post(string $uri, array $data = []): array
    {
        $this->client->request('POST', $uri, [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($data));

        return json_decode($this->client->getResponse()->getContent(), true);
    }

    private function get(string $uri): array
    {
        $this->client->request('GET', $uri);

        return json_decode($this->client->getResponse()->getContent(), true);
    }

    private function createStore(): int
    {
        $response = $this->post('/api/stores', [
            'code' => 'MAG001',
            'name' => 'Boutique Test',
            'address' => [
                'street' => '1 rue Test',
                'postalCode' => '75001',
                'city' => 'Paris',
                'country' => 'FR',
            ],
        ]);

        return $response['data']['id'];
    }

    // =========================================================================
    // Workflow complet
    // =========================================================================

    public function test_full_sale_workflow(): void
    {
        // 1. Créer un magasin
        $storeId = $this->createStore();
        $this->assertResponseStatusCodeSame(201);

        // 2. Créer une vente
        $response = $this->post('/api/sales', [
            'storeId' => $storeId,
            'operatorCode' => 'VEN001',
        ]);
        $this->assertResponseStatusCodeSame(201);
        $saleId = $response['data']['id'];
        $this->assertSame('draft', $response['data']['status']);

        // 3. Ajouter une ligne (2 x 25€ HT, TVA 20%)
        $response = $this->post("/api/sales/{$saleId}/lines", [
            'productSku' => 'TSH001',
            'productName' => 'T-Shirt',
            'quantity' => 2,
            'unitPriceHt' => 25.00,
            'taxRate' => 20.00,
        ]);
        $this->assertResponseIsSuccessful();
        $this->assertEquals(50.0, $response['data']['totalHt']);
        $this->assertEquals(60.0, $response['data']['totalTtc']);

        // 4. Finaliser
        $response = $this->post("/api/sales/{$saleId}/finalize");
        $this->assertResponseIsSuccessful();
        $this->assertSame('pending_payment', $response['data']['status']);

        // 5. Payer (60€ en carte)
        $response = $this->post("/api/sales/{$saleId}/payments", [
            'method' => 'card',
            'amount' => 60.00,
            'reference' => 'TXN-TEST-001',
        ]);
        $this->assertResponseIsSuccessful();
        $this->assertSame('pending_certification', $response['data']['status']);
        $this->assertTrue($response['data']['isFullyPaid']);

        // 6. Certifier
        $response = $this->post("/api/sales/{$saleId}/certify");
        $this->assertResponseIsSuccessful();
        $this->assertSame('certified', $response['data']['status']);
        $this->assertNotNull($response['data']['certifiedAt']);
    }

    // =========================================================================
    // Règles métier via API
    // =========================================================================

    public function test_cannot_add_line_to_finalized_sale(): void
    {
        $storeId = $this->createStore();

        $response = $this->post('/api/sales', ['storeId' => $storeId, 'operatorCode' => 'VEN001']);
        $saleId = $response['data']['id'];

        $this->post("/api/sales/{$saleId}/lines", [
            'productSku' => 'PRD001', 'productName' => 'Test', 'quantity' => 1, 'unitPriceHt' => 10.00, 'taxRate' => 20.00,
        ]);

        $this->post("/api/sales/{$saleId}/finalize");

        // Tenter d'ajouter une ligne après finalisation
        $response = $this->post("/api/sales/{$saleId}/lines", [
            'productSku' => 'PRD002', 'productName' => 'Interdit', 'quantity' => 1, 'unitPriceHt' => 5.00, 'taxRate' => 20.00,
        ]);

        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('DRAFT', $response['error']);
    }

    public function test_cannot_finalize_empty_sale(): void
    {
        $storeId = $this->createStore();

        $response = $this->post('/api/sales', ['storeId' => $storeId, 'operatorCode' => 'VEN001']);
        $saleId = $response['data']['id'];

        $response = $this->post("/api/sales/{$saleId}/finalize");

        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('no lines', $response['error']);
    }

    public function test_cannot_cancel_certified_sale(): void
    {
        $storeId = $this->createStore();

        // Créer une vente certifiée
        $response = $this->post('/api/sales', ['storeId' => $storeId, 'operatorCode' => 'VEN001']);
        $saleId = $response['data']['id'];
        $this->post("/api/sales/{$saleId}/lines", [
            'productSku' => 'PRD001', 'productName' => 'Test', 'quantity' => 1, 'unitPriceHt' => 10.00, 'taxRate' => 20.00,
        ]);
        $this->post("/api/sales/{$saleId}/finalize");
        $this->post("/api/sales/{$saleId}/payments", ['method' => 'cash', 'amount' => 12.00]);
        $this->post("/api/sales/{$saleId}/certify");

        // Tenter d'annuler
        $response = $this->post("/api/sales/{$saleId}/cancel");

        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('certified', strtolower($response['error']));
    }

    // =========================================================================
    // Consultation
    // =========================================================================

    public function test_get_sale_returns_details_with_lines(): void
    {
        $storeId = $this->createStore();

        $response = $this->post('/api/sales', ['storeId' => $storeId, 'operatorCode' => 'VEN001']);
        $saleId = $response['data']['id'];

        $this->post("/api/sales/{$saleId}/lines", [
            'productSku' => 'TSH001', 'productName' => 'T-Shirt', 'quantity' => 3, 'unitPriceHt' => 20.00, 'taxRate' => 20.00,
        ]);

        $response = $this->get("/api/sales/{$saleId}");

        $this->assertResponseIsSuccessful();
        $this->assertCount(1, $response['data']['lines']);
        $this->assertSame('TSH001', $response['data']['lines'][0]['productSku']);
        $this->assertSame(3, $response['data']['lines'][0]['quantity']);
    }
}
