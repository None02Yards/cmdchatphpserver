<?php // src/Domain/Status.php
declare(strict_types=1);
namespace Src\Domain;
final class Status {
    public function __construct(
        public string $nick,
        public string $status,  // online|away|busy
        public \DateTimeImmutable $ts
    ) {}
}
