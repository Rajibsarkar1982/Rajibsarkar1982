<?php
require_once __DIR__ . '/Database.php';

class Payment
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function create(array $data): int
    {
        $id = $this->db->insert(
            'INSERT INTO payments
                (expenditure_id, amount, payment_method, reference_number, payment_date, notes, paid_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['expenditure_id'],
                $data['amount'],
                $data['payment_method'] ?? null,
                $data['reference_number'] ?? null,
                $data['payment_date'],
                $data['notes'] ?? null,
                $data['paid_by'],
            ]
        );

        // Mark expenditure as paid
        $this->db->execute(
            'UPDATE expenditures SET payment_status="paid" WHERE id=?',
            [$data['expenditure_id']]
        );

        return $id;
    }

    public function findByExpenditureId(int $expenditureId): ?array
    {
        return $this->db->fetch(
            'SELECT p.*, u.name AS paid_by_name
             FROM payments p
             LEFT JOIN users u ON u.id = p.paid_by
             WHERE p.expenditure_id = ?
             ORDER BY p.id DESC
             LIMIT 1',
            [$expenditureId]
        );
    }

    public function allWithExpenditure(): array
    {
        return $this->db->fetchAll(
            'SELECT p.*, e.head, e.amount AS exp_amount, u.name AS paid_by_name
             FROM payments p
             JOIN expenditures e ON e.id = p.expenditure_id
             LEFT JOIN users u ON u.id = p.paid_by
             ORDER BY p.payment_date DESC, p.id DESC'
        );
    }
}
