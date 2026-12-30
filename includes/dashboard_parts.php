<?php
function show_cards(array $cards): void
{
    echo '<div class="row g-3 mb-4">';
    $icons = ['bi-people', 'bi-box-seam', 'bi-shop', 'bi-receipt', 'bi-cart3', 'bi-graph-up'];
    $i = 0;
    foreach ($cards as $label => $value) {
        $icon = $icons[$i % count($icons)];
        $i++;
        echo '<div class="col-6 col-xl-3"><div class="stat-card"><i class="bi ' . $icon . '"></i><span>'
           . e($label) . '</span><strong>' . e((string) $value) . '</strong></div></div>';
    }
    echo '</div>';
}

function show_table(string $heading, array $rows): void
{
    echo '<div class="panel"><div class="panel-head"><h2>' . e($heading) . '</h2></div>';
    if (!$rows) {
        echo '<p class="text-muted mb-0">No records yet.</p></div>';
        return;
    }
    echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr>';
    foreach (array_keys($rows[0]) as $col) {
        if ($col === '_actions') {
            echo '<th></th>';
        } else {
            echo '<th>' . e((string) $col) . '</th>';
        }
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $key => $value) {
            echo $key === '_actions' ? '<td class="text-end text-nowrap">' . $value . '</td>' : '<td>' . e((string) $value) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div></div>';
}

function csrf_delete_btn(string $action, int $id, string $label = 'Delete'): string
{
    return '<form method="post" action="' . e($action) . '" class="d-inline" data-confirm="Delete this record?">'
         . csrf_field()
         . '<input type="hidden" name="do" value="delete">'
         . '<input type="hidden" name="id" value="' . (int) $id . '">'
         . '<button class="btn btn-sm btn-outline-danger">' . e($label) . '</button></form>';
}
