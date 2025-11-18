<?php // src/Domain/Message.php
declare(strict_types=1);
namespace Src\Domain;
final class Message {
    public function __construct(
        public string $nick,
        public string $room,
        public string $text,
        public \DateTimeImmutable $ts
    ) {}
}
