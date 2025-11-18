<?php // src/Repository/PdoFileRepository.php
declare(strict_types=1);
namespace Src\Repository;

use PDO;
use Src\Domain\FileTransfer;

final class PdoFileRepository {
    public function __construct(private PDO $pdo) {}

    public function log(FileTransfer $f): void {
        $sql = "INSERT INTO file_transfers (nick, filename, size_bytes, ts)
                VALUES (:nick, :filename, :size, :ts)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nick'     => $f->nick,
            ':filename' => $f->filename,
            ':size'     => $f->size,
            ':ts'       => $f->ts->format('Y-m-d H:i:s'),
        ]);
    }
}
