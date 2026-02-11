<?php

namespace App\Tests\Unit\Dto;

use App\Dto\FeedbackRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

class FeedbackRequestValidationTest extends TestCase
{
    private function validator()
    {
        return Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testBlankFieldsViolations(): void
    {
        $dto = new FeedbackRequest();
        $dto->email = '';
        $dto->message = '';

        $violations = $this->validator()->validate($dto);

        $fields = [];
        foreach ($violations as $v) {
            $fields[] = $v->getPropertyPath();
        }

        self::assertContains('email', $fields);
        self::assertContains('message', $fields);
    }
}

