<!-- Global Quick Search & Module Finder Modal -->
<div class="modal fade" id="globalSearchModal" tabindex="-1" aria-labelledby="globalSearchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header border-bottom p-3">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-0 fs-5 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" id="globalSearchModalInput" class="form-control border-0 shadow-none fs-6" placeholder="Type to search modules, medicines, invoices or settings..." autofocus>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3" style="max-height: 400px; overflow-y: auto;">
                <div class="text-uppercase small text-muted fw-bold px-2 mb-2">Quick Navigation</div>
                <div class="list-group list-group-flush" id="searchQuickLinks">
                    <a href="{{ route('dashboard') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-3 mb-1 border-0 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-grid-1x2 text-primary fs-5"></i>
                            <span class="fw-semibold">1. Dashboard</span>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary">Active</span>
                    </a>
                    <a href="{{ route('pos') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-3 mb-1 border-0 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-calculator text-success fs-5"></i>
                            <span class="fw-semibold">2. POS & Sales</span>
                        </div>
                        <span class="badge bg-primary-subtle text-primary">Terminal</span>
                    </a>
                    <a href="{{ route('medicines') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-3 mb-1 border-0 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-capsule text-info fs-5"></i>
                            <span class="fw-semibold">3. Medicines Catalog</span>
                        </div>
                        <span class="badge bg-info-subtle text-info">Drugs</span>
                    </a>
                    <a href="{{ route('inventory') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-3 mb-1 border-0 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-boxes text-warning fs-5"></i>
                            <span class="fw-semibold">4. Inventory & Stock</span>
                        </div>
                        <span class="badge bg-warning-subtle text-warning">Batches</span>
                    </a>
                    <a href="{{ route('purchases') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-3 mb-1 border-0 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-cart-check text-purple fs-5"></i>
                            <span class="fw-semibold">5. Purchases & GRN</span>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary">Procurement</span>
                    </a>
                    <a href="{{ route('prescriptions') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-3 mb-1 border-0 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-file-earmark-medical text-primary fs-5"></i>
                            <span class="fw-semibold">8. Prescriptions</span>
                        </div>
                        <span class="badge bg-primary-subtle text-primary">Rx</span>
                    </a>
                    <a href="{{ route('reports') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-3 mb-1 border-0 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-file-earmark-bar-graph text-success fs-5"></i>
                            <span class="fw-semibold">12. Reports Center</span>
                        </div>
                        <span class="badge bg-success-subtle text-success">Financial &amp; Stock</span>
                    </a>
                    <a href="{{ route('analytics') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-3 mb-1 border-0 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-graph-up-arrow text-info fs-5"></i>
                            <span class="fw-semibold">13. Smart Analytics</span>
                        </div>
                        <span class="badge bg-info-subtle text-info">Forecasting</span>
                    </a>
                    <a href="{{ route('lookup') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-3 mb-1 border-0 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-search text-danger fs-5"></i>
                            <span class="fw-semibold">14. Rapid Medicine Lookup</span>
                        </div>
                        <span class="badge bg-danger-subtle text-danger">Search</span>
                    </a>
                </div>
            </div>
            <div class="modal-footer bg-body-tertiary py-2 px-3 justify-content-between border-top">
                <span class="small text-muted"><kbd class="bg-body text-body border">ESC</kbd> to close &bull; <kbd class="bg-body text-body border">&uarr;&darr;</kbd> to navigate</span>
                <span class="badge bg-primary-subtle text-primary">Smart Pharmacy Suite</span>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('globalSearchModalInput');
    const searchLinks = document.getElementById('searchQuickLinks');
    if (searchInput && searchLinks) {
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().trim();
            const items = searchLinks.querySelectorAll('.list-group-item');
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }
});
</script>
