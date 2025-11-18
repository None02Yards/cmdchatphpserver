<?php // src/Repository/PdoMessageRepository.php
declare(strict_types=1);
namespace Src\Repository;

use PDO;
use Src\Domain\Message;

final class PdoMessageRepository {
    public function __construct(private PDO $pdo) {}

    public function log(Message $m): void {
        $sql = "INSERT INTO messages (nick, room, text, ts)
                VALUES (:nick, :room, :text, :ts)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nick' => $m->nick,
            ':room' => $m->room,
            ':text' => $m->text,
            ':ts'   => $m->ts->format('Y-m-d H:i:s'),
        ]);
    }
}
