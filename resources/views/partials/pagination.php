<?php if ($result->lastPage() > 1): ?>
    <nav aria-label="Paginación" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
        <span class="small text-secondary">
            Página <?= $e($result->page) ?> de <?= $e($result->lastPage()) ?> · <?= $e($result->total) ?> registro(s)
        </span>
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= !$result->hasPrevious() ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= $e($queryUrl($paginationPath, [...$paginationFilters, 'page' => max(1, $result->page - 1), 'per_page' => $result->perPage])) ?>">Anterior</a>
            </li>
            <li class="page-item disabled"><span class="page-link"><?= $e($result->page) ?></span></li>
            <li class="page-item <?= !$result->hasNext() ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= $e($queryUrl($paginationPath, [...$paginationFilters, 'page' => min($result->lastPage(), $result->page + 1), 'per_page' => $result->perPage])) ?>">Siguiente</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
