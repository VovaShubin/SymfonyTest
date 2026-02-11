<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class FeedbackRequest
{
    #[Assert\NotBlank(message: 'Укажите email')]
    #[Assert\Email(message: 'Некорректный email')]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\NotBlank(message: 'Введите сообщение')]
    #[Assert\Length(min: 5, max: 2000, minMessage: 'Сообщение слишком короткое', maxMessage: 'Сообщение слишком длинное')]
    public string $message = '';
}

