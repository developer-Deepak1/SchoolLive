<?php
namespace SchoolLive\Modules\Schools\Repositories;

use PDO;
use SchoolLive\Core\Database;

final class SchoolRepository implements SchoolRepositoryInterface {
    private PDO $connection;

    public function __construct(?PDO $connection = null) {
        $this->connection = $connection ?? (new Database())->getConnection();
    }

    public function findById(int $id): ?array {
        $stmt = $this->connection->prepare('SELECT * FROM Tm_Schools WHERE SchoolID = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByUserId(int $userId): ?array {
        $stmt = $this->connection->prepare('SELECT s.* FROM Tm_Schools s JOIN Tx_Users u ON u.SchoolID = s.SchoolID WHERE u.UserID = :uid LIMIT 1');
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
