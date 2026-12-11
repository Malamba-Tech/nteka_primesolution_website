<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/** Model base: acesso PDO e paginação. Usar sempre parâmetros nomeados (:nome). */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Executa $sql paginado. Devolve: data, total, page, per_page, last_page, from, to.
     */
    protected function paginate(string $sql, array $params, int $page, ?int $perPage = null): array
    {
        $perPage = $perPage ?? (int) config('app.per_page', 15);

        $count = $this->db->prepare("SELECT COUNT(*) FROM ({$sql}) AS _t");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $lastPage);
        $offset = ($page - 1) * $perPage;

        $stmt = $this->db->prepare($sql . ' LIMIT :_limit OFFSET :_offset');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':_limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':_offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data'      => $stmt->fetchAll(),
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $lastPage,
            'from'      => $total ? $offset + 1 : 0,
            'to'        => min($offset + $perPage, $total),
        ];
    }
}
