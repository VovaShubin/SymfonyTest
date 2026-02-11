<?php

namespace App\Tests\Unit\Dto;

use App\Dto\RegisterRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

class RegisterRequestValidationTest extends TestCase
{
    private function validator()
    {
        return Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testPasswordMismatchViolation(): void
    {
        $dto = new RegisterRequest();
        $dto->name = 'Иван';
        $dto->email = 'ivan@example.com';
        $dto->phone = '+79991112233';
        $dto->password = 'secret12';
        $dto->passwordRepeat = 'secret13';

        $violations = $this->validator()->validate($dto);

        $messages = [];
        foreach ($violations as $v) {
            $messages[$v->getPropertyPath()][] = $v->getMessage();
        }

        self::assertArrayHasKey('passwordRepeat', $messages);
        self::assertContains('Пароли не совпадают', $messages['passwordRepeat']);
    }

    public function testInvalidEmailViolation(): void
    {
        $dto = new RegisterRequest();
        $dto->name = 'Иван';
        $dto->email = 'bad-email';
        $dto->phone = '+79991112233';
        $dto->password = 'secret12';
        $dto->passwordRepeat = 'secret12';

        $violations = $this->validator()->validate($dto);

        $hasEmailError = false;
        foreach ($violations as $v) {
            if ($v->getPropertyPath() === 'email') {
                $hasEmailError = true;
            }
        }
        self::assertTrue($hasEmailError);
    }
}

