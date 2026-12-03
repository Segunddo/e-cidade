<?php

namespace App\Pagination;

use Illuminate\Pagination\LengthAwarePaginator as PaginadorLaravel;

/**
 * O Laravel 11+ (8.5) acrescenta a chave 'page' a cada item de 'links'; o Laravel 8 (7.4) nao tem a chave.
 * Sem ela as duas versoes devolvem a mesma paginacao.
 */
class LengthAwarePaginator extends PaginadorLaravel
{
    public function linkCollection()
    {
        return parent::linkCollection()->map(function ($link) {
            unset($link['page']);
            return $link;
        });
    }
}
