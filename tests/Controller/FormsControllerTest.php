<?php

namespace App\Tests\Controller;

use App\Entity\FeedbackMessage;
use App\Entity\RegisteredUser;
use App\Tests\DatabaseTestCase;
use Doctrine\ORM\EntityManagerInterface;

class FormsControllerTest extends DatabaseTestCase
{
    /**
     * @return array{register: string, feedback: string}
     */
    private function getCsrfTokensFromFormsPage($client): array
    {
        $crawler = $client->request('GET', '/forms');

        $registerToken = $crawler->filter('#register-form input[name="_token"]')->attr('value');
        $feedbackToken = $crawler->filter('#feedback-form input[name="_token"]')->attr('value');

        self::assertNotEmpty($registerToken);
        self::assertNotEmpty($feedbackToken);

        return ['register' => $registerToken, 'feedback' => $feedbackToken];
    }

    public function testFormsPageRenders(): void
    {
        $client = static::createClient();
        $this->rebuildDatabaseSchema();
        $client->request('GET', '/forms');

        self::assertResponseIsSuccessful();
        $content = $client->getResponse()->getContent() ?: '';
        self::assertStringContainsString('Регистрация', $content);
        self::assertStringContainsString('Обратная связь', $content);
    }

    public function testRegisterValidationErrors(): void
    {
        $client = static::createClient();
        $this->rebuildDatabaseSchema();
        $tokens = $this->getCsrfTokensFromFormsPage($client);

        $client->request('POST', '/api/register', [
            '_token' => $tokens['register'],
            'name' => 'A',
            'email' => 'bad-email',
            'phone' => 'xxx',
            'password' => '1',
            'passwordRepeat' => '2',
        ]);

        self::assertResponseStatusCodeSame(422);
        $json = json_decode($client->getResponse()->getContent() ?: '', true);
        self::assertIsArray($json);
        self::assertFalse($json['ok']);
        self::assertArrayHasKey('errors', $json);
        self::assertArrayHasKey('name', $json['errors']);
        self::assertArrayHasKey('email', $json['errors']);
        self::assertArrayHasKey('phone', $json['errors']);
        self::assertArrayHasKey('passwordRepeat', $json['errors']);
    }

    public function testRegisterSuccessPersistsAndReturnsUser(): void
    {
        $client = static::createClient();
        $this->rebuildDatabaseSchema();
        $tokens = $this->getCsrfTokensFromFormsPage($client);

        $client->request('POST', '/api/register', [
            '_token' => $tokens['register'],
            'name' => 'Иван',
            'email' => 'ivan@example.com',
            'phone' => '+7 999 111-22-33',
            'password' => 'secret12',
            'passwordRepeat' => 'secret12',
        ]);

        self::assertResponseIsSuccessful();
        $json = json_decode($client->getResponse()->getContent() ?: '', true);
        self::assertTrue($json['ok']);
        self::assertSame('Иван', $json['user']['name']);
        self::assertSame('ivan@example.com', $json['user']['email']);
        self::assertSame('+7 999 111-22-33', $json['user']['phone']);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $repo = $em->getRepository(RegisteredUser::class);

        $user = $repo->findOneBy(['email' => 'ivan@example.com']);
        self::assertNotNull($user);
        self::assertSame('Иван', $user->getName());
    }

    public function testRegisterDuplicateEmailReturns422(): void
    {
        $client = static::createClient();
        $this->rebuildDatabaseSchema();
        $tokens = $this->getCsrfTokensFromFormsPage($client);

        $client->request('POST', '/api/register', [
            '_token' => $tokens['register'],
            'name' => 'Иван',
            'email' => 'dup@example.com',
            'phone' => '+79991112233',
            'password' => 'secret12',
            'passwordRepeat' => 'secret12',
        ]);
        self::assertResponseIsSuccessful();

        $client->request('POST', '/api/register', [
            '_token' => $tokens['register'],
            'name' => 'Пётр',
            'email' => 'dup@example.com',
            'phone' => '+79990000000',
            'password' => 'secret12',
            'passwordRepeat' => 'secret12',
        ]);

        self::assertResponseStatusCodeSame(422);
        $json = json_decode($client->getResponse()->getContent() ?: '', true);
        self::assertIsArray($json);
        self::assertFalse($json['ok']);
        self::assertArrayHasKey('email', $json['errors']);
    }

    public function testFeedbackUsesRegisteredUserNameFromSession(): void
    {
        $client = static::createClient();
        $this->rebuildDatabaseSchema();
        $tokens = $this->getCsrfTokensFromFormsPage($client);

        // register user in DB
        $client->request('POST', '/api/register', [
            '_token' => $tokens['register'],
            'name' => 'Мария',
            'email' => 'maria@example.com',
            'phone' => '+79991110000',
            'password' => 'secret12',
            'passwordRepeat' => 'secret12',
        ]);
        self::assertResponseIsSuccessful();

        $client->request('POST', '/api/feedback', [
            '_token' => $tokens['feedback'],
            'email' => 'maria@example.com',
            'message' => 'Привет! Это сообщение.',
        ]);

        self::assertResponseIsSuccessful();
        $json = json_decode($client->getResponse()->getContent() ?: '', true);
        self::assertTrue($json['ok']);
        self::assertSame('Мария', $json['feedback']['author']);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $repo = $em->getRepository(FeedbackMessage::class);
        $msg = $repo->find($json['feedback']['id']);
        self::assertNotNull($msg);
        self::assertNotNull($msg->getUser());
        self::assertSame('Мария', $msg->getUser()->getName());
    }

    public function testFeedbackUsesEmailWhenNoRegisteredUserForThatEmail(): void
    {
        $client1 = static::createClient();
        $this->rebuildDatabaseSchema();
        $tokens1 = $this->getCsrfTokensFromFormsPage($client1);
        $client1->request('POST', '/api/register', [
            '_token' => $tokens1['register'],
            'name' => 'Антон',
            'email' => 'anton@example.com',
            'phone' => '+79992223344',
            'password' => 'secret12',
            'passwordRepeat' => 'secret12',
        ]);
        self::assertResponseIsSuccessful();

        // feedback for unknown email must stay as email
        self::ensureKernelShutdown();
        $client2 = static::createClient();
        $tokens2 = $this->getCsrfTokensFromFormsPage($client2);
        $client2->request('POST', '/api/feedback', [
            '_token' => $tokens2['feedback'],
            'email' => 'unknown@example.com',
            'message' => 'Сообщение без сессии.',
        ]);

        self::assertResponseIsSuccessful();
        $json = json_decode($client2->getResponse()->getContent() ?: '', true);
        self::assertTrue($json['ok']);
        self::assertSame('unknown@example.com', $json['feedback']['author']);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $repo = $em->getRepository(FeedbackMessage::class);
        $msg = $repo->find($json['feedback']['id']);
        self::assertNotNull($msg);
        self::assertNull($msg->getUser());
    }

    public function testInvalidCsrfReturns419(): void
    {
        $client = static::createClient();
        $this->rebuildDatabaseSchema();
        $client->request('POST', '/api/register', [
            '_token' => 'bad',
            'name' => 'Иван',
            'email' => 'x@example.com',
            'phone' => '+79991112233',
            'password' => 'secret12',
            'passwordRepeat' => 'secret12',
        ]);

        self::assertResponseStatusCodeSame(419);
    }
}

