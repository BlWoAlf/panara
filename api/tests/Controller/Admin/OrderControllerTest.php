<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Vehicle;
use App\Tests\ApiWebTestCase;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class OrderControllerTest extends ApiWebTestCase
{
    private function validOrderPayload(array $overrides = []): array
    {
        return array_replace([
            'address' => 'ул. Ленина, 10',
            'workDatetime' => '2026-08-20T10:00:00+00:00',
            'description' => 'Замена масла',
            'worksList' => [
                ['name' => 'Замена масла', 'cost' => 500, 'time' => 30],
            ],
            'partsList' => [
                ['name' => 'Масляный фильтр', 'number' => 'OF-123', 'cost' => 800, 'count' => 1],
            ],
            'status' => 1,
            'payment' => 1500.5,
        ], $overrides);
    }

    private function createOrder(KernelBrowser $client, string $token, array $overrides = []): array
    {
        $this->jsonRequest($client, 'POST', '/api/admin/orders/store', $this->validOrderPayload($overrides), [
            'Authorization' => 'Bearer '.$token,
        ]);

        self::assertResponseIsSuccessful();

        /** @var array<string, mixed> $response */
        $response = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        return $response;
    }

    public function testIndexRequiresAuthentication(): void
    {
        self::initializeDatabase();

        $client = static::createClient();
        $client->request('GET', '/api/admin/orders');

        self::assertResponseStatusCodeSame(401);
    }

    public function testIndexIsForbiddenForNonAdmin(): void
    {
        self::initializeDatabase();

        $client = static::createClient();
        $auth = $this->registerUser($client);

        $this->jsonRequest($client, 'GET', '/api/admin/orders', headers: [
            'Authorization' => 'Bearer '.$auth['token'],
        ]);

        self::assertResponseStatusCodeSame(403);

        /** @var array<string, mixed> $response */
        $response = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('Недостаточно прав для выполнения запроса.', $response['message']);
    }

    public function testIndexReturnsPaginatedOrders(): void
    {
        self::initializeDatabase();

        $client = static::createClient();
        $admin = $this->createAdminAuthHeader($client);

        $this->createOrder($client, $admin['token']);
        $this->createOrder($client, $admin['token']);
        $this->createOrder($client, $admin['token']);

        $this->jsonRequest($client, 'GET', '/api/admin/orders?page=1&limit=2', headers: [
            'Authorization' => 'Bearer '.$admin['token'],
        ]);

        self::assertResponseIsSuccessful();

        /** @var array<string, mixed> $response */
        $response = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertArrayHasKey('data', $response);
        self::assertCount(2, $response['data']);
        self::assertArrayHasKey('workDatetime', $response['data'][0]);
        self::assertArrayHasKey('status', $response['data'][0]);

        self::assertSame(1, $response['meta']['page']);
        self::assertSame(2, $response['meta']['limit']);
    }

    public function testVehicleIsReturnedOnCreateShowAndIndex(): void
    {
        self::initializeDatabase();
        $client = static::createClient();
        $admin = $this->createAdminAuthHeader($client);
        $headers = ['Authorization' => 'Bearer '.$admin['token']];
        $vehicle = (new Vehicle())->setName('Toyota Corolla')->setIdentifierCode('A123BC');
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        $manager->persist($vehicle);
        $manager->flush();

        $expected = ['id' => $vehicle->getId(), 'name' => 'Toyota Corolla', 'identifierCode' => 'A123BC'];
        $order = $this->createOrder($client, $admin['token'], ['vehicle' => $vehicle->getId()]);
        self::assertSame($expected, $order['vehicle']);
        self::assertArrayNotHasKey('vehicleId', $order);

        $this->jsonRequest($client, 'GET', '/api/admin/orders/'.$order['id'], headers: $headers);
        self::assertResponseIsSuccessful();
        $details = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($expected, $details['vehicle']);

        $this->jsonRequest($client, 'GET', '/api/admin/orders?page=1&limit=1', headers: $headers);
        self::assertResponseIsSuccessful();
        $page = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($order['id'], $page['data'][0]['id']);
        self::assertSame($expected, $page['data'][0]['vehicle']);
        self::assertArrayNotHasKey('vehicleId', $page['data'][0]);
    }

    public function testShowReturnsRequestedOrderWithWorksAndParts(): void
    {
        self::initializeDatabase();
        $client = static::createClient();
        $admin = $this->createAdminAuthHeader($client);
        $master = $this->registerUser($client);
        $expectedMaster = ['id' => $master['response']['id'], 'name' => $master['name']];
        $order = $this->createOrder($client, $admin['token'], ['master' => $expectedMaster['id']]);
        self::assertSame($expectedMaster, $order['master']);
        $this->createOrder($client, $admin['token'], ['description' => 'Диагностика']);

        $this->jsonRequest($client, 'GET', '/api/admin/orders/'.$order['id'], headers: [
            'Authorization' => 'Bearer '.$admin['token'],
        ]);

        self::assertResponseStatusCodeSame(200);
        $response = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($order['id'], $response['id']);
        self::assertArrayNotHasKey('masterId', $response);
        self::assertSame($expectedMaster, $response['master']);
        self::assertSame('Замена масла', $response['description']);
        self::assertSame($order['workDatetime'], $response['workDatetime']);
        self::assertSame($order['status'], $response['status']);
        self::assertSame('Замена масла', $response['worksList'][0]['name']);
        self::assertSame('OF-123', $response['partsList'][0]['number']);
    }

    public function testShowRequiresAuthentication(): void
    {
        self::initializeDatabase();
        $client = static::createClient();
        $client->request('GET', '/api/admin/orders/1');
        self::assertResponseStatusCodeSame(401);
    }

    public function testShowIsForbiddenForNonAdmin(): void
    {
        self::initializeDatabase();
        $client = static::createClient();
        $user = $this->registerUser($client);
        $this->jsonRequest($client, 'GET', '/api/admin/orders/1', headers: [
            'Authorization' => 'Bearer '.$user['token'],
        ]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testShowReturnsNotFoundForMissingOrder(): void
    {
        self::initializeDatabase();
        $client = static::createClient();
        $admin = $this->createAdminAuthHeader($client);
        $this->jsonRequest($client, 'GET', '/api/admin/orders/0', headers: [
            'Authorization' => 'Bearer '.$admin['token'],
        ]);
        self::assertResponseStatusCodeSame(404);
        self::assertJsonStringEqualsJsonString('{"message":"Заявка не найдена."}', $client->getResponse()->getContent());
    }

    public function testShowReturnsNotFoundForSoftDeletedOrder(): void
    {
        self::initializeDatabase();
        $client = static::createClient();
        $admin = $this->createAdminAuthHeader($client);
        $order = $this->createOrder($client, $admin['token']);
        $repository = self::getContainer()->get(OrderRepository::class);
        $repository->delete($repository->find($order['id']));

        $this->jsonRequest($client, 'GET', '/api/admin/orders/'.$order['id'], headers: [
            'Authorization' => 'Bearer '.$admin['token'],
        ]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testStoreCreatesOrder(): void
    {
        self::initializeDatabase();

        $client = static::createClient();
        $admin = $this->createAdminAuthHeader($client);

        $order = $this->createOrder($client, $admin['token']);

        self::assertArrayHasKey('id', $order);
        self::assertSame('ул. Ленина, 10', $order['address']);
        self::assertSame('Замена масла', $order['description']);
        self::assertSame(1, $order['status']);
        self::assertSame(1500.5, $order['payment']);
        self::assertCount(1, $order['worksList']);
        self::assertSame('Замена масла', $order['worksList'][0]['name']);
        self::assertSame(30, $order['worksList'][0]['time']);
        self::assertCount(1, $order['partsList']);
        self::assertSame('Масляный фильтр', $order['partsList'][0]['name']);
        self::assertSame('OF-123', $order['partsList'][0]['number']);
        self::assertSame(1, $order['partsList'][0]['count']);
        self::assertArrayHasKey('vehicle', $order);
        self::assertNull($order['vehicle']);
        self::assertArrayNotHasKey('masterId', $order);
        self::assertArrayHasKey('master', $order);
        self::assertNull($order['master']);
        self::assertNull($order['clientId']);
    }

    public function testStoreRequiresAuthentication(): void
    {
        self::initializeDatabase();

        $client = static::createClient();
        $this->jsonRequest($client, 'POST', '/api/admin/orders/store', $this->validOrderPayload());

        self::assertResponseStatusCodeSame(401);
    }

    public function testStoreIsForbiddenForNonAdmin(): void
    {
        self::initializeDatabase();

        $client = static::createClient();
        $auth = $this->registerUser($client);

        $this->jsonRequest($client, 'POST', '/api/admin/orders/store', $this->validOrderPayload(), [
            'Authorization' => 'Bearer '.$auth['token'],
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    #[DataProvider('invalidOrderPayloadProvider')]
    public function testStoreReturnsValidationErrorForInvalidPayload(array $payload, string $field): void
    {
        self::initializeDatabase();

        $client = static::createClient();
        $admin = $this->createAdminAuthHeader($client);

        $this->jsonRequest($client, 'POST', '/api/admin/orders/store', $payload, [
            'Authorization' => 'Bearer '.$admin['token'],
        ]);

        self::assertResponseStatusCodeSame(422);

        /** @var array<string, mixed> $response */
        $response = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('Ошибка валидации.', $response['message']);
        self::assertArrayHasKey('errors', $response);
        self::assertArrayHasKey($field, $response['errors']);
        self::assertNotEmpty($response['errors'][$field]);
    }

    public static function invalidOrderPayloadProvider(): iterable
    {
        $valid = [
            'address' => 'ул. Ленина, 10',
            'workDatetime' => '2026-08-20T10:00:00+00:00',
            'status' => 1,
        ];

        yield 'address is missing' => [
            'payload' => array_diff_key($valid, ['address' => null]),
            'field' => 'address',
        ];

        yield 'address is too short' => [
            'payload' => array_merge($valid, ['address' => 'A']),
            'field' => 'address',
        ];

        yield 'workDatetime is missing' => [
            'payload' => array_diff_key($valid, ['workDatetime' => null]),
            'field' => 'workDatetime',
        ];

        yield 'status is missing' => [
            'payload' => array_diff_key($valid, ['status' => null]),
            'field' => 'status',
        ];

        yield 'worksList item is missing name' => [
            'payload' => array_merge($valid, [
                'worksList' => [
                    ['cost' => 500, 'time' => 30],
                ],
            ]),
            'field' => 'worksList[0].name',
        ];

        yield 'worksList item is missing cost' => [
            'payload' => array_merge($valid, [
                'worksList' => [
                    ['name' => 'Замена масла', 'time' => 30],
                ],
            ]),
            'field' => 'worksList[0].cost',
        ];

        yield 'worksList item is missing time' => [
            'payload' => array_merge($valid, [
                'worksList' => [
                    ['name' => 'Замена масла', 'cost' => 500],
                ],
            ]),
            'field' => 'worksList[0].time',
        ];

        yield 'partsList item is missing name' => [
            'payload' => array_merge($valid, [
                'partsList' => [
                    ['number' => 'OF-123', 'cost' => 800, 'count' => 1],
                ],
            ]),
            'field' => 'partsList[0].name',
        ];

        yield 'partsList item is missing number' => [
            'payload' => array_merge($valid, [
                'partsList' => [
                    ['name' => 'Масляный фильтр', 'cost' => 800, 'count' => 1],
                ],
            ]),
            'field' => 'partsList[0].number',
        ];

        yield 'partsList item is missing cost' => [
            'payload' => array_merge($valid, [
                'partsList' => [
                    ['name' => 'Масляный фильтр', 'number' => 'OF-123', 'count' => 1],
                ],
            ]),
            'field' => 'partsList[0].cost',
        ];

        yield 'partsList item is missing count' => [
            'payload' => array_merge($valid, [
                'partsList' => [
                    ['name' => 'Масляный фильтр', 'number' => 'OF-123', 'cost' => 800],
                ],
            ]),
            'field' => 'partsList[0].count',
        ];
    }
}
