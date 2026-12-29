<?php
/**
 * app/core/Pagination.php
 * Calcul de pagination (aucune requête SQL : le contrôleur exécute LIMIT/OFFSET).
 *
 *   $p = Pagination::make($total, (int) ($_GET['page'] ?? 1));
 *   ... LIMIT :limit OFFSET :offset  avec $p['perPage'] et $p['offset']
 *   Vue : require partial 'pagination' avec $pagination = $p et $baseParams
 */
final class Pagination
{
    public static function make(int $total, int $page = 1, ?int $perPage = null): array
    {
        $perPage ??= (int) config('per_page', 10);
        $pages    = max(1, (int) ceil($total / $perPage));
        $page     = min(max(1, $page), $pages);

        return [
            'total'   => $total,
            'perPage' => $perPage,
            'page'    => $page,
            'pages'   => $pages,
            'offset'  => ($page - 1) * $perPage,
        ];
    }
}
