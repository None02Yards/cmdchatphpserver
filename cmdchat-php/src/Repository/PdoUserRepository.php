<?php // src/Repository/PdoUserRepository.php
declare(strict_types=1);
namespace Src\Repository;

use PDO;

final class PdoUserRepository {
    public function __construct(private PDO $pdo) {}

    public function upsertUser(string $nick): void {
        $sql = "INSERT INTO users (nick, created_at)
                VALUES (:nick, NOW())
                ON DUPLICATE KEY UPDATE nick = nick";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':nick' => $nick]);
    }

    public function setStatus(string $nick, string $status, \DateTimeImmutable $ts): void {
        $this->upsertUser($nick);
        $sql = "INSERT INTO user_status (nick, status, ts) VALUES (:nick, :status, :ts)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nick'   => $nick,
            ':status' => $status,
            ':ts'     => $ts->format('Y-m-d H:i:s'),
        ]);
    }
}
