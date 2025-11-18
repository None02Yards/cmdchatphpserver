<?php 
declare(strict_types=1);
namespace Src\Service;

use Src\Domain\Message;
use Src\Domain\FileTransfer;
use Src\Repository\PdoUserRepository;
use Src\Repository\PdoMessageRepository;
use Src\Repository\PdoFileRepository;

final class ChatService {
    public function __construct(
        private PdoUserRepository $userRepo,
        private PdoMessageRepository $messageRepo,
        private PdoFileRepository $fileRepo
    ) {}

    public function setStatus(string $nick, string $status, \DateTimeImmutable $ts): void {
        $this->userRepo->setStatus($nick, $status, $ts);
    }

    public function logMessage(string $nick, string $room, string $text, \DateTimeImmutable $ts): void {
        $this->userRepo->upsertUser($nick);
        $this->messageRepo->log(new Message($nick, $room, $text, $ts));
    }

    public function logFile(string $nick, string $filename, int $size, \DateTimeImmutable $ts): void {
        $this->userRepo->upsertUser($nick);
        $this->fileRepo->log(new FileTransfer($nick, $filename, $size, $ts));
    }

    // Optional
    public function sessionEvent(string $nick, string $event, \DateTimeImmutable $ts): void {
        $this->userRepo->upsertUser($nick);
       
        error_log(sprintf('[cmdchat] %s %s @ %s', $nick, $event, $ts->format(DATE_RFC3339)));
    }
}
