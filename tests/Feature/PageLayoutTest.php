<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('app layout contains preloader and session storage scripts', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee('id="global-preloader"', false);
    $response->assertSee('sessionStorage.getItem(\'has_visited\')', false);
    $response->assertSee('.preloader-hidden #global-preloader', false);
});

test('customer product page renders successfully', function () {
    $response = $this->get('/product');

    $response->assertStatus(200);
    $response->assertSee('Products');
});

test('admin category pages render breadcrumbs', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.category.create'))
        ->assertSuccessful()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('Catalog management')
        ->assertSee('id="image-preview"', false)
        ->assertSee('URL.createObjectURL(file)', false);

    $this->actingAs($admin)
        ->get(route('admin.category.details'))
        ->assertSuccessful()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('Category Details');
});

test('admin product details page renders breadcrumbs', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.product.details'))
        ->assertSuccessful()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('Products')
        ->assertSee('Product Details')
        ->assertSee('View Vendor Details');
});

test('admin vendor and user details pages render breadcrumbs and headers', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.vendor.details'))
        ->assertSuccessful()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('Vendor management')
        ->assertSee('Review vendor, business, verification, and account information.');

    $this->actingAs($admin)
        ->get(route('admin.user.details'))
        ->assertSuccessful()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('User management')
        ->assertSee('Review the registered user information.')
        ->assertSee('id="user-orders-list"', false)
        ->assertSee('Order history')
        ->assertSee('min-h-[calc(100vh-7rem)]', false);
});

test('admin user details API includes activity and order history', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $order = Order::factory()->for($user)->create([
        'order_number' => 'ORD-DETAILS-1',
        'total_amount' => 1250,
    ]);

    $this->actingAs($admin)
        ->getJson("/api/users/{$user->id}")
        ->assertSuccessful()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.orders_count', 1)
        ->assertJsonPath('user.orders.0.id', $order->id)
        ->assertJsonPath('user.orders.0.order_number', 'ORD-DETAILS-1');
});

test('admin navbar renders the authenticated admin image', function () {
    $admin = User::factory()->admin()->create([
        'image' => 'profile-images/admin-avatar.jpg',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('data-s3-key="profile-images/admin-avatar.jpg"', false)
        ->assertSee('data-s3-auto="true"', false);
});

test('vendor profile exposes the tab switcher to inline handlers', function () {
    $vendor = User::factory()->vendor()->create();

    $this->actingAs($vendor)
        ->get(route('vendor.profile'))
        ->assertSuccessful()
        ->assertSee('window.switchTab = function', false);
});

test('customer wishlist page renders for guest with sign in prompt', function () {
    $response = $this->get(route('wishlist'));

    $response->assertStatus(200);
    $response->assertSee('My Wishlist');
    $response->assertSee('Sign In to View Your Wishlist');
});

test('customer wishlist page renders empty state for authenticated user with no items', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('wishlist'))
        ->assertStatus(200)
        ->assertSee('My Wishlist')
        ->assertSee('Your Wishlist is Empty');
});

test('customer wishlist page displays wishlisted products', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Premium Wireless Headphones',
        'price' => 1999.00,
        'stock' => 10,
    ]);

    Wishlist::create([
        'user_id' => $user->id,
        'product_id' => $product->id,
    ]);

    $this->actingAs($user)
        ->get(route('wishlist'))
        ->assertStatus(200)
        ->assertSee('My Wishlist')
        ->assertSee('Saved Items')
        ->assertSee('Premium Wireless Headphones')
        ->assertSee('In Stock')
        ->assertSee('Add to Cart');
});

test('customer cart page renders for guest with sign in prompt', function () {
    $response = $this->get(route('cart'));

    $response->assertStatus(200);
    $response->assertSee('Shopping Cart');
    $response->assertSee('Sign In to View Your Cart');
});

test('customer cart page renders empty state for authenticated user with no items', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('cart'))
        ->assertStatus(200)
        ->assertSee('Shopping Cart')
        ->assertSee('Your Shopping Cart is Empty');
});

test('customer cart page displays items and complete order button', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Ergonomic Gaming Chair',
        'price' => 8499.00,
        'stock' => 5,
    ]);

    Cart::create([
        'user_id' => $user->id,
        'product_id' => $product->id,
        'quantity' => 2,
    ]);

    $this->actingAs($user)
        ->get(route('cart'))
        ->assertStatus(200)
        ->assertSee('Shopping Cart')
        ->assertSee('Ergonomic Gaming Chair')
        ->assertSee('Order Summary')
        ->assertSee('Complete Order');
});

test('customer order checkout page requires authentication', function () {
    $response = $this->get(route('customer.order'));

    $response->assertRedirect(route('login'));
});

test('customer order checkout page renders 4-step flow for authenticated user with cart', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Mechanical Wireless Keyboard',
        'price' => 3499.00,
        'stock' => 8,
    ]);

    Cart::create([
        'user_id' => $user->id,
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->actingAs($user)
        ->get(route('customer.order'))
        ->assertStatus(200)
        ->assertSee('Checkout')
        ->assertSee('Delivery Details')
        ->assertSee('Order Review')
        ->assertSee('Payment')
        ->assertSee('Confirmation')
        ->assertSee('Mechanical Wireless Keyboard');
});
