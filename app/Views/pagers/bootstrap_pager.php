<?php
/** @var \CodeIgniter\Pager\PagerRenderer $pager */
// No llamar a setSurroundCount(0): PagerRenderer::updatePages(0) fija $last = $current
// y provoca que hasNextPage() devuelva siempre false.
$hasPrev     = $pager->hasPreviousPage();
$hasNext     = $pager->hasNextPage();
$currentPage = $pager->getCurrentPageNumber();
$totalPages  = $pager->getPageCount();
?>

<div class="d-flex flex-column align-items-center gap-2 mt-3">
    <nav aria-label="Navegación de páginas">
        <ul class="pagination pagination-sm justify-content-center mb-0">
            <?php if ($hasPrev): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= $pager->getFirst() ?>" aria-label="Primera página" title="Primera página">
                        <i class="ti ti-chevrons-left fs-4"></i>
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?= $pager->getPreviousPage() ?>" aria-label="Anterior" title="Anterior">
                        <i class="ti ti-chevron-left fs-4"></i>
                    </a>
                </li>
            <?php else: ?>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true"><i class="ti ti-chevrons-left fs-4"></i></span>
                </li>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true"><i class="ti ti-chevron-left fs-4"></i></span>
                </li>
            <?php endif ?>

            <?php if ($hasNext): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= $pager->getNextPage() ?>" aria-label="Siguiente" title="Siguiente">
                        <i class="ti ti-chevron-right fs-4"></i>
                    </a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="<?= $pager->getLast() ?>" aria-label="Última página" title="Última página">
                        <i class="ti ti-chevrons-right fs-4"></i>
                    </a>
                </li>
            <?php else: ?>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true"><i class="ti ti-chevron-right fs-4"></i></span>
                </li>
                <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true"><i class="ti ti-chevrons-right fs-4"></i></span>
                </li>
            <?php endif ?>
        </ul>
    </nav>

    <div class="text-muted small">
        Página <?= $currentPage ?> de <?= number_format($totalPages) ?>
    </div>
</div>
