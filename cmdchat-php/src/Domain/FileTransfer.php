<?php // src/Domain/FileTransfer.php
declare(strict_types=1);
namespace Src\Domain;
final class FileTransfer {
    public function __construct(
        public string $nick,
        public string $filename,
        public int $size,
        public \DateTimeImmutable $ts
    ) {}
}
