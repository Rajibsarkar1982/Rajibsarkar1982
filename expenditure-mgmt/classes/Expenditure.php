<?php
require_once __DIR__ . '/Database.php';

class Expenditure
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function create(array $data): int
    {
        return $this->db->insert(
            'INSERT INTO expenditures
                (head, description, amount, bill_file, operator_id, expenditure_date, status)
             VALUES (?, ?, ?, ?, ?, ?, "pending")',
            [
                $data['head'],
                $data['description'] ?? null,
                $data['amount'],
                $data['bill_file'] ?? null,
                $data['operator_id'],
                $data['expenditure_date'],
            ]
        );
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetch(
            'SELECT e.*,
                    op.name AS operator_name,
                    ad.name AS admin_name
             FROM expenditures e
             LEFT JOIN users op ON op.id = e.operator_id
             LEFT JOIN users ad ON ad.id = e.admin_id
             WHERE e.id = ?',
            [$id]
        );
    }

    public function listAll(array $filters = []): array
    {
        $sql = 'SELECT e.*, op.name AS operator_name, ad.name AS admin_name
                FROM expenditures e
                LEFT JOIN users op ON op.id = e.operator_id
                LEFT JOIN users ad ON ad.id = e.admin_id
                WHERE 1=1';
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= ' AND e.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['payment_status'])) {
            $sql .= ' AND e.payment_status = ?';
            $params[] = $filters['payment_status'];
        }
        if (!empty($filters['operator_id'])) {
            $sql .= ' AND e.operator_id = ?';
            $params[] = (int) $filters['operator_id'];
        }
        if (!empty($filters['head'])) {
            $sql .= ' AND e.head LIKE ?';
            $params[] = '%' . $filters['head'] . '%';
        }
        if (!empty($filters['from_date'])) {
            $sql .= ' AND e.expenditure_date >= ?';
            $params[] = $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $sql .= ' AND e.expenditure_date <= ?';
            $params[] = $filters['to_date'];
        }

        $sql .= ' ORDER BY e.expenditure_date DESC, e.id DESC';

        return $this->db->fetchAll($sql, $params);
    }

    public function approve(int $id, int $adminId, ?string $remarks = null): int
    {
        return $this->db->execute(
            'UPDATE expenditures SET status="approved", admin_id=?, admin_remarks=?, approved_at=NOW()
             WHERE id=? AND status="pending"',
            [$adminId, $remarks, $id]
        );
    }

    public function reject(int $id, int $adminId, ?string $remarks = null): int
    {
        return $this->db->execute(
            'UPDATE expenditures SET status="rejected", admin_id=?, admin_remarks=?, approved_at=NOW()
             WHERE id=? AND status="pending"',
            [$adminId, $remarks, $id]
        );
    }

    public function markPaid(int $id): int
    {
        return $this->db->execute(
            'UPDATE expenditures SET payment_status="paid" WHERE id=?',
            [$id]
        );
    }

    public function totalsByHead(string $period = 'monthly', array $filters = []): array
    {
        // period: weekly | monthly
        $dateExpr = $period === 'weekly'
            ? "DATE_FORMAT(e.expenditure_date, '%x-W%v')"
            : "DATE_FORMAT(e.expenditure_date, '%Y-%m')";

        $sql = "SELECT e.head,
                       $dateExpr AS period,
                       SUM(e.amount) AS total,
                       SUM(CASE WHEN e.payment_status='paid' THEN e.amount ELSE 0 END) AS paid,
                       SUM(CASE WHEN e.payment_status='pending' THEN e.amount ELSE 0 END) AS pending,
                       COUNT(*) AS count
                FROM expenditures e
                WHERE e.status='approved'";
        $params = [];

        if (!empty($filters['head'])) {
            $sql .= ' AND e.head LIKE ?';
            $params[] = '%' . $filters['head'] . '%';
        }
        if (!empty($filters['from_date'])) {
            $sql .= ' AND e.expenditure_date >= ?';
            $params[] = $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $sql .= ' AND e.expenditure_date <= ?';
            $params[] = $filters['to_date'];
        }

        $sql .= ' GROUP BY e.head, period ORDER BY period DESC, e.head ASC';
        return $this->db->fetchAll($sql, $params);
    }

    public function dashboardStats(?int $operatorId = null): array
    {
        $where = '';
        $params = [];
        if ($operatorId) {
            $where = ' WHERE operator_id = ?';
            $params[] = $operatorId;
        }
        $row = $this->db->fetch(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status='pending'  THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) AS approved_count,
                SUM(CASE WHEN status='rejected' THEN 1 ELSE 0 END) AS rejected_count,
                SUM(CASE WHEN status='approved' AND payment_status='pending' THEN 1 ELSE 0 END) AS unpaid_count,
                COALESCE(SUM(CASE WHEN status='approved' THEN amount ELSE 0 END),0) AS approved_amount,
                COALESCE(SUM(CASE WHEN status='approved' AND payment_status='paid'    THEN amount ELSE 0 END),0) AS paid_amount,
                COALESCE(SUM(CASE WHEN status='approved' AND payment_status='pending' THEN amount ELSE 0 END),0) AS unpaid_amount
             FROM expenditures" . $where,
            $params
        );
        return $row ?: [];
    }
}
