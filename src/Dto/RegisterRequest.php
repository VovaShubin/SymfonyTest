<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class RegisterRequest
{
    #[Assert\NotBlank(message: 'Укажите имя')]
    #[Assert\Length(min: 2, max: 120, minMessage: 'Имя слишком короткое', maxMessage: 'Имя слишком длинное')]
    public string $name = '';

    #[Assert\NotBlank(message: 'Укажите email')]
    #[Assert\Email(message: 'Некорректный email')]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\NotBlank(message: 'Укажите телефон')]
    #[Assert\Length(min: 7, max: 30)]
    #[Assert\Regex(pattern: '/^\\+?[0-9\\s\\-\\(\\)]{7,30}$/', message: 'Некорректный телефон')]
    public string $phone = '';

    #[Assert\NotBlank(message: 'Укажите пароль')]
    #[Assert\Length(min: 6, max: 72, minMessage: 'Пароль слишком короткий')]
    public string $password = '';

    #[Assert\NotBlank(message: 'Повторите пароль')]
    #[Assert\EqualTo(propertyPath: 'password', message: 'Пароли не совпадают')]
    public string $passwordRepeat = '';
}

