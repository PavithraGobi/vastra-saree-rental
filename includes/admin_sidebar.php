<?php
/**
 * Shared admin sidebar — included by dashboard.php, manage-products.php,
 * orders.php, return-management.php, coupons.php, users.php, newsletter.php,
 * and ml-insights.php.
 *
 * Set $admin_active before including this file to highlight the current
 * page, e.g.:  $admin_active = 'dashboard';
 *
 * Valid values: dashboard | products | orders | users | returns | coupons | newsletter | ml_insights | reviews
 */
$admin_active = $admin_active ?? '';
?>
    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            VASTRA
            <span>Admin Panel</span>
        </div>
        
        <!-- Dashboard -->
        <a href="<?= url('admin/dashboard.php') ?>"<?= $admin_active === 'dashboard' ? ' class="active"' : '' ?>>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2"/><path d="M2 12h20"/><path d="M12 2v20"/></svg>
            Dashboard
        </a>
        
        <!-- Products -->
        <a href="<?= url('admin/manage-products.php') ?>"<?= $admin_active === 'products' ? ' class="active"' : '' ?>>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2"/><path d="M2 7h20"/><path d="M7 2v20"/></svg>
            Products
        </a>
        
        <!-- Add Product -->
        <a href="<?= url('admin/add-product.php') ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v12M6 12h12"/></svg>
            Add Product
        </a>
        
        <!-- Orders -->
        <a href="<?= url('admin/orders.php') ?>"<?= $admin_active === 'orders' ? ' class="active"' : '' ?>>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 01-8 0"/></svg>
            Orders
        </a>
        
        <!-- Users -->
        <a href="<?= url('admin/users.php') ?>"<?= $admin_active === 'users' ? ' class="active"' : '' ?>>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Users
        </a>
        
        <!-- Returns -->
        <a href="<?= url('admin/return-management.php') ?>"<?= $admin_active === 'returns' ? ' class="active"' : '' ?>>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 109-9 9.75 9.75 0 00-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
            Returns
        </a>
        
        <!-- Coupons -->
        <a href="<?= url('admin/coupons.php') ?>"<?= $admin_active === 'coupons' ? ' class="active"' : '' ?>>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7v10l10 5 10-5V7l-10-5z"/><path d="M2 7l10 5 10-5"/><path d="M12 22V12"/></svg>
            Coupons
        </a>
        
        <!-- Newsletter -->
        <a href="<?= url('admin/newsletter.php') ?>"<?= $admin_active === 'newsletter' ? ' class="active"' : '' ?>>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            Newsletter
        </a>

        <!-- ML Insights -->
        <a href="<?= url('admin/ml-insights.php') ?>"<?= $admin_active === 'ml_insights' ? ' class="active"' : '' ?>>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
            ML Insights
        </a>

        <!-- Reviews -->
        <a href="<?= url('admin/reviews.php') ?>"<?= $admin_active === 'reviews' ? ' class="active"' : '' ?>>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            Reviews
        </a>
        
        <!-- Divider -->
        <div class="sidebar-divider"></div>
        
        <!-- View Site -->
        <a href="<?= url('index.php') ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1"/></svg>
            View Site
        </a>
        
        <!-- Footer -->
        <div class="sidebar-footer">VASTRA v1.0</div>
    </aside>