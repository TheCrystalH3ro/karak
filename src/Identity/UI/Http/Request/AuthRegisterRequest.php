<?php

declare(strict_types=1);

namespace App\Identity\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final class AuthRegisterRequest
{
    #[Assert\NotBlank()]
    #[Assert\Length(min: 3, max: 255)]
    public string $username;

    #[Assert\NotBlank()]
    #[Assert\Length(min: 8, max: 4096)]
    public string $password;
}
