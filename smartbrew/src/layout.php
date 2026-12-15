<?php
declare(strict_types=1);

function sb_header(string $title, string $mode = 'customer'): void
{
    $name = sb_config()['app']['name'];
    $cart = sb_cart_count();
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' · ' . e($name) . '</title>';
    echo '<link rel="icon" href="' . e(sb_asset('favicon.svg')) . '">';
    echo '<link rel="stylesheet" href="' . e(sb_asset('vendor/bootstrap/css/bootstrap.min.css')) . '">';
    echo '<link rel="stylesheet" href="' . e(sb_asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) . '">';
    echo '<link rel="stylesheet" href="' . e(sb_asset('css/app.css')) . '">';
    echo '</head><body class="mode-' . e($mode) . '">';
    echo '<a class="skip-link" href="#main">Skip to content</a>';
    if ($mode !== 'bare') {
        echo '<header class="topbar"><div class="topbar-inner">';
        echo '<a class="brand" href="' . e(sb_url($mode === 'customer' ? 'index.php' : 'dashboard.php')) . '"><img src="' . e(sb_asset('images/mark.jpg')) . '" alt="" width="42" height="42"><span>SmartBrew <em>AI</em></span></a>';
        echo '<nav class="main-nav" aria-label="Primary">';
        if ($mode === 'customer') {
            echo '<a href="' . e(sb_url('menu.php')) . '">Menu</a>';
            if (!empty($_SESSION['customer_id'])) {
                echo '<a href="' . e(sb_url('rewards.php')) . '">Rewards</a>';
                echo '<a href="' . e(sb_url('history.php')) . '">Orders</a>';
            }
            echo '<a class="nav-cart" href="' . e(sb_url('cart.php')) . '"><i class="bi bi-cup-hot" aria-hidden="true"></i> Cart';
            if ($cart > 0) {
                echo ' <span class="count">' . (int) $cart . '</span>';
            }
            echo '</a>';
        } else {
            echo '<a href="' . e(sb_url('dashboard.php')) . '">Dashboard</a>';
            echo '<a href="' . e(sb_url('presenter.php')) . '">Presenter</a>';
            echo '<a href="' . e(sb_url('index.php')) . '">Guest screen</a>';
        }
        echo '</nav></div></header>';
    }
    echo '<main id="main">';
    $flash = sb_take_flash();
    if ($flash) {
        echo '<div class="wrap"><div class="flash flash-' . e($flash['type']) . '" role="status">' . e($flash['message']) . '</div></div>';
    }
}

function sb_footer(bool $charts = false, string $beforeApp = ''): void
{
    echo '</main><footer class="site-footer"><div class="wrap footer-row">';
    echo '<span>SmartBrew AI exhibition prototype</span>';
    echo '<span>Simulated orders only · No facial recognition</span>';
    echo '</div></footer>';
    echo '<script src="' . e(sb_asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) . '"></script>';
    echo $beforeApp;
    echo '<script src="' . e(sb_asset('js/app.js')) . '"></script>';
    if ($charts) {
        echo '<script src="' . e(sb_asset('vendor/chart.umd.min.js')) . '"></script>';
        echo '<script src="' . e(sb_asset('js/dashboard.js')) . '"></script>';
    }
    echo '</body></html>';
}

function sb_product_media(array $product): string
{
    $src = sb_asset('images/' . $product['image']);
    return '<img src="' . e($src) . '" alt="' . e($product['name']) . '" loading="lazy">';
}
