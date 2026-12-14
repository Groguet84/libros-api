<?php

namespace App\Tests\Functional;

use App\Entity\User;

final class AuthTest extends ApiTestCase
{
    public function testRegister(): void
    {
        $response = $this->request('POST', '/api/register', [
            'email' => ' Ana@Example.com ',
            'password' => 'secret-password',
            'displayName' => 'Ana',
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('ana@example.com', $response['email']);
        self::assertSame('Ana', $response['displayName']);
        self::assertArrayNotHasKey('password', $response);

        $user = $this->entityManager()->getRepository(User::class)->findOneBy(['email' => 'ana@example.com']);
        self::assertNotSame('secret-password', $user->getPassword());
    }

    public function testRegisterRejectsAnEmailThatIsAlreadyRegistered(): void
    {
        $this->createUser('ana@example.com');

        $response = $this->request('POST', '/api/register', [
            'email' => 'ANA@example.com',
            'password' => 'secret-password',
            'displayName' => 'Another Ana',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['email'], self::violationPaths($response));
    }

    public function testRegisterValidatesThePayload(): void
    {
        $response = $this->request('POST', '/api/register', [
            'email' => 'not-an-email',
            'password' => 'short',
            'displayName' => ' ',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['email', 'password', 'displayName', 'displayName'], self::violationPaths($response));
    }

    public function testLoginReturnsATokenThatAuthenticatesTheUser(): void
    {
        $this->createUser('ana@example.com', 'secret-password');

        $response = $this->request('POST', '/api/login', ['email' => 'ana@example.com', 'password' => 'secret-password']);

        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('token', $response);

        $this->client->request('GET', '/api/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$response['token']]);

        self::assertResponseIsSuccessful();
        self::assertSame('ana@example.com', json_decode($this->client->getResponse()->getContent(), true)['email']);
    }

    public function testLoginRejectsAWrongPassword(): void
    {
        $this->createUser('ana@example.com', 'secret-password');

        $this->request('POST', '/api/login', ['email' => 'ana@example.com', 'password' => 'wrong-password']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testMeRequiresAToken(): void
    {
        $this->request('GET', '/api/me');

        self::assertResponseStatusCodeSame(401);
    }
}
