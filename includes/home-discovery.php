<?php
$filterItems = [
    ['label' => 'All Updates', 'term' => ''],
    ['label' => 'All India', 'term' => 'all india'],
    ['label' => 'Uttar Pradesh', 'term' => 'uttar pradesh'],
    ['label' => 'Bihar', 'term' => 'bihar'],
    ['label' => 'Railway', 'term' => 'railway'],
    ['label' => 'SSC', 'term' => 'ssc'],
    ['label' => 'Banking', 'term' => 'bank'],
    ['label' => 'Defence', 'term' => 'army navy air force defence'],
    ['label' => 'Private Jobs', 'term' => 'private jobs'],
];
?>
<section class="nn-discovery nn-discovery--slim" aria-label="Filter and save updates">
    <div class="container">
        <div class="nn-quick-toolbar">
            <div class="nn-filter-row" id="nnHomeFilters" aria-label="Filter homepage updates">
                <?php foreach ($filterItems as $index => $filter): ?>
                    <button
                        type="button"
                        class="nn-filter-chip<?php echo $index === 0 ? ' is-active' : ''; ?>"
                        data-filter="<?php echo htmlspecialchars($filter['term'], ENT_QUOTES, 'UTF-8'); ?>"
                    ><?php echo htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8'); ?></button>
                <?php endforeach; ?>
            </div>

            <button type="button" class="nn-saved-open" id="nnSavedOpen">
                <i class="bi bi-bookmark-heart-fill"></i>
                Saved <span id="nnSavedCount">0</span>
            </button>
        </div>
    </div>
</section>

<div class="nn-saved-panel" id="nnSavedPanel" aria-hidden="true">
    <button type="button" class="nn-saved-backdrop" data-saved-close aria-label="Close saved jobs"></button>
    <aside role="dialog" aria-modal="true" aria-labelledby="nnSavedTitle">
        <div class="nn-saved-header">
            <div>
                <span class="nn-eyebrow">Your shortlist</span>
                <h2 id="nnSavedTitle">Saved Jobs</h2>
            </div>
            <button type="button" data-saved-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="nnSavedList" class="nn-saved-list"></div>
        <p class="nn-saved-note">Saved only in this browser. No account is required.</p>
    </aside>
</div>
