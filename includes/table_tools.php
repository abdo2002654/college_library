<?php
function libraryTablePageInfo($totalRows, $rowsPerPage) {
    $requestedPage = $_GET["page"] ?? 1;
    $validatedPage = is_scalar($requestedPage)
        ? filter_var((string)$requestedPage, FILTER_VALIDATE_INT)
        : false;
    $totalPages = max(1, (int)ceil($totalRows / $rowsPerPage));
    $page = $validatedPage !== false && $validatedPage > 0
        ? min($validatedPage, $totalPages)
        : 1;

    return [
        "page" => $page,
        "per_page" => $rowsPerPage,
        "offset" => ($page - 1) * $rowsPerPage,
        "total_rows" => $totalRows,
        "total_pages" => $totalPages,
        "first_row" => $totalRows > 0 ? (($page - 1) * $rowsPerPage) + 1 : 0,
        "last_row" => min($page * $rowsPerPage, $totalRows)
    ];
}

function renderLibraryPagination($pageInfo, $queryParameters) {
    if ($pageInfo["total_pages"] < 2) {
        return;
    }

    $pageUrl = static function ($page) use ($queryParameters) {
        $parameters = $queryParameters;
        $parameters["page"] = $page;

        return "?" . htmlspecialchars(http_build_query($parameters), ENT_QUOTES, "UTF-8");
    };

    $currentPage = $pageInfo["page"];
    $totalPages = $pageInfo["total_pages"];
    $startPage = max(1, $currentPage - 1);
    $endPage = min($totalPages, $currentPage + 1);
    ?>
    <nav class="pagination" aria-label="<?= htmlspecialchars(tr("Pagination"), ENT_QUOTES, "UTF-8") ?>">
        <p class="pagination-summary">
            <?= tr(
                "Showing %s–%s of %s",
                formatLocaleNumber($pageInfo["first_row"]),
                formatLocaleNumber($pageInfo["last_row"]),
                formatLocaleNumber($pageInfo["total_rows"])
            ) ?>
        </p>
        <div class="pagination-actions">
            <?php if ($currentPage > 1): ?>
                <a class="pagination-link" href="<?= $pageUrl($currentPage - 1) ?>" rel="prev"><?= tr("Previous") ?></a>
            <?php endif; ?>
            <?php if ($startPage > 1): ?>
                <a class="pagination-link" href="<?= $pageUrl(1) ?>">1</a>
                <?php if ($startPage > 2): ?><span class="pagination-ellipsis" aria-hidden="true">…</span><?php endif; ?>
            <?php endif; ?>
            <?php for ($page = $startPage; $page <= $endPage; $page++): ?>
                <a class="pagination-link<?= $page === $currentPage ? " is-current" : "" ?>"
                   href="<?= $pageUrl($page) ?>"
                   <?= $page === $currentPage ? 'aria-current="page"' : "" ?>>
                    <span class="visually-hidden"><?= tr("Page ") ?></span><?= formatLocaleNumber($page) ?>
                </a>
            <?php endfor; ?>
            <?php if ($endPage < $totalPages): ?>
                <?php if ($endPage < $totalPages - 1): ?><span class="pagination-ellipsis" aria-hidden="true">…</span><?php endif; ?>
                <a class="pagination-link" href="<?= $pageUrl($totalPages) ?>"><?= formatLocaleNumber($totalPages) ?></a>
            <?php endif; ?>
            <?php if ($currentPage < $totalPages): ?>
                <a class="pagination-link" href="<?= $pageUrl($currentPage + 1) ?>" rel="next"><?= tr("Next") ?></a>
            <?php endif; ?>
        </div>
    </nav>
    <?php
}
