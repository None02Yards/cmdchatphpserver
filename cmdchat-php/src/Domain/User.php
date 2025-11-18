<?php // src/Domain/User.php
declare(strict_types=1);
namespace Src\Domain;
final class User {
    public function __construct(public string $nick) {}
}
