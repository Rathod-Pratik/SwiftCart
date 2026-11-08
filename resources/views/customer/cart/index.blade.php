@extends('layouts.app')
@section('title', 'Shopping Cart - SwiftCart')
@section('content')
    <x-header>Shopping Cart</x-header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 min-h-[60vh]">
        @guest
            {{-- Guest State --}}
            <div class="rounded-3xl bg-white border border-gray-100 p-10 md:p-14 text-center max-w-lg mx-auto shadow-sm my-8">
                <div class="w-20 h-20 bg-amber-50 text-[#d09523] rounded-full flex items-center justify-center mx-auto mb-5 shadow-inner">
                    <x-lucide-shopping-cart class="w-10 h-10" />
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Sign In to View Your Cart</h2>
                <p class="text-gray-500 text-sm mb-6 leading-relaxed">
                    Items in your cart are synced to your account so you can continue your checkout anytime from any device.
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a href="{{ route('login') }}?redirect={{ urlencode('/cart') }}"
                       class="w-full sm:w-auto px-6 py-3 bg-[#204d4f] hover:bg-[#1a3f41] text-white text-sm font-semibold rounded-xl transition duration-200 shadow-sm flex items-center justify-center gap-2">
                        <x-lucide-user class="w-4 h-4" />
                        <span>Sign In</span>
                    </a>
                    <a href="{{ route('register') }}"
                       class="w-full sm:w-auto px-6 py-3 bg-[#d09523] hover:bg-[#f4b942] text-white text-sm font-semibold rounded-xl transition duration-200 shadow-sm text-center">
                        Create Account
                    </a>
                </div>
            </div>
        @else
            @php
                $itemCount = $cartItems->count();
                $subtotal = 0;
                foreach ($cartItems as $item) {
                    $p = $item->product;
                    if ($p) {
                        $unitP = (float) $p->price;
                        if ((float) $p->discount > 0) {
                            $unitP = $unitP - ($unitP * ((float) $p->discount / 100));
                        }
                        $subtotal += $unitP * (int) $item->quantity;
                    }
                }
            @endphp

            {{-- Empty Cart State --}}
            <div id="cart-empty-state" class="{{ $itemCount === 0 ? 'flex' : 'hidden' }} flex-col items-center justify-center rounded-3xl bg-white border border-gray-100 p-10 md:p-14 text-center max-w-lg mx-auto shadow-sm my-8">
                <div class="w-20 h-20 bg-teal-50 text-[#204d4f] rounded-full flex items-center justify-center mx-auto mb-5 shadow-inner">
                    <x-lucide-shopping-bag class="w-10 h-10" />
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Your Shopping Cart is Empty</h2>
                <p class="text-gray-500 text-sm mb-6 leading-relaxed">
                    Looks like you haven't added anything to your cart yet. Explore our collection to find something you'll love!
                </p>
                <a href="{{ route('product') }}"
                   class="inline-flex items-center gap-2 px-6 py-3 bg-[#204d4f] hover:bg-[#1a3f41] text-white text-sm font-semibold rounded-xl transition duration-200 shadow-sm group">
                    <x-lucide-shopping-bag class="w-4 h-4 transition-transform group-hover:scale-110" />
                    <span>Explore Products</span>
                    <x-lucide-arrow-right class="w-4 h-4 transition-transform group-hover:translate-x-1" />
                </a>
            </div>

            {{-- Active Cart Content --}}
            <div id="cart-content" class="{{ $itemCount > 0 ? 'block' : 'hidden' }}">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
                    
                    {{-- Left Column: Cart Items List --}}
                    <div class="lg:col-span-2 space-y-4">
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                            <div class="flex items-center gap-3">
                                <h2 class="text-xl md:text-2xl font-bold text-gray-900">Cart Items</h2>
                                <span id="cart-count-badge" class="px-3 py-1 text-xs font-semibold rounded-full bg-[#204d4f]/10 text-[#204d4f]">
                                    <span id="cart-total-count">{{ $itemCount }}</span> {{ $itemCount === 1 ? 'item' : 'items' }}
                                </span>
                            </div>
                            <a href="{{ route('product') }}"
                               class="inline-flex items-center gap-1.5 text-sm font-medium text-[#204d4f] hover:text-[#1a3f41] transition group">
                                <x-lucide-arrow-left class="w-4 h-4 transition-transform group-hover:-translate-x-1" />
                                <span>Continue Shopping</span>
                            </a>
                        </div>

                        {{-- Items Container --}}
                        <div id="cart-items-list" class="space-y-4">
                            @foreach ($cartItems as $item)
                                @php
                                    $product = $item->product;
                                    if (! $product) {
                                        continue;
                                    }
                                    $rawImage = $product->image;
                                    $imageKey = is_array($rawImage) ? ($rawImage[0] ?? '') : $rawImage;
                                    $hasDiscount = (float) $product->discount > 0;
                                    $unitPrice = $hasDiscount
                                        ? (float) $product->price - ((float) $product->price * ((float) $product->discount / 100))
                                        : (float) $product->price;
                                    $lineTotal = $unitPrice * (int) $item->quantity;
                                    $stock = (int) ($product->stock ?? 99);
                                @endphp

                                <div class="cart-item-row relative bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-xs hover:shadow-md transition duration-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
                                     data-cart-id="{{ $item->id }}"
                                     data-product-id="{{ $product->id }}"
                                     data-product-name="{{ $product->name }}"
                                     data-unit-price="{{ $unitPrice }}"
                                     data-stock="{{ $stock }}">
                                    
                                    {{-- Product Info Group (Image + Name) --}}
                                    <div class="flex items-center gap-4 min-w-0 flex-1">
                                        <a href="{{ url('/productdetails?productId=' . $product->id) }}"
                                           class="w-20 h-20 sm:w-24 sm:h-24 bg-gray-50 rounded-xl p-2 shrink-0 flex items-center justify-center overflow-hidden border border-gray-100/80 group">
                                            <img src="{{ asset('images/placeholder.png') }}"
                                                 data-s3-key="{{ $imageKey }}"
                                                 data-s3-auto="true"
                                                 alt="{{ $product->name }}"
                                                 class="s3-img max-h-full max-w-full object-contain group-hover:scale-105 transition-transform duration-200"
                                                 onerror="this.src='{{ asset('images/placeholder.png') }}'" />
                                        </a>

                                        <div class="min-w-0 flex-1">
                                            @if ($product->category)
                                                <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-0.5">
                                                    {{ $product->category->name }}
                                                </p>
                                            @endif
                                            <h3 class="text-sm sm:text-base font-semibold text-gray-900 hover:text-[#204d4f] transition-colors truncate"
                                                title="{{ $product->name }}">
                                                <a href="{{ url('/productdetails?productId=' . $product->id) }}">
                                                    {{ $product->name }}
                                                </a>
                                            </h3>
                                            
                                            <div class="mt-1 flex items-baseline gap-2">
                                                <span class="text-sm font-bold text-[#204d4f]">
                                                    ₹{{ number_format($unitPrice, 2) }}
                                                </span>
                                                @if ($hasDiscount)
                                                    <span class="text-xs text-gray-400 line-through">
                                                        ₹{{ number_format((float) $product->price, 2) }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="mt-1 text-[11px] text-gray-400">
                                                Stock: <span class="text-gray-600 font-medium">{{ $stock }}</span> available
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Quantity & Total Actions Group --}}
                                    <div class="flex items-center justify-between sm:justify-end gap-5 w-full sm:w-auto pt-3 sm:pt-0 border-t sm:border-t-0 border-gray-100">
                                        
                                        {{-- Quantity Selector --}}
                                        <div class="flex items-center border border-gray-200 rounded-xl bg-gray-50/50 p-0.5">
                                            <button type="button"
                                                    class="qty-decrease-btn w-8 h-8 rounded-lg flex items-center justify-center text-gray-600 hover:text-gray-900 hover:bg-white transition disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
                                                    {{ $item->quantity <= 1 ? 'disabled' : '' }}
                                                    aria-label="Decrease quantity">
                                                <x-lucide-minus class="w-3.5 h-3.5" />
                                            </button>
                                            
                                            <span class="qty-display w-10 text-center text-sm font-semibold text-gray-800 select-none">
                                                {{ $item->quantity }}
                                            </span>

                                            <button type="button"
                                                    class="qty-increase-btn w-8 h-8 rounded-lg flex items-center justify-center text-gray-600 hover:text-gray-900 hover:bg-white transition disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
                                                    {{ $item->quantity >= $stock ? 'disabled' : '' }}
                                                    aria-label="Increase quantity">
                                                <x-lucide-plus class="w-3.5 h-3.5" />
                                            </button>
                                        </div>

                                        {{-- Line Total --}}
                                        <div class="text-right min-w-[80px]">
                                            <p class="text-sm font-bold text-gray-900">
                                                ₹<span class="line-total-amount">{{ number_format($lineTotal, 2) }}</span>
                                            </p>
                                        </div>

                                        {{-- Remove Item Button --}}
                                        <button type="button"
                                                class="remove-cart-btn p-2 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition cursor-pointer focus:outline-none"
                                                title="Remove item"
                                                aria-label="Remove item">
                                            <x-lucide-trash-2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Right Column: Order Summary & Complete Order --}}
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-3xl border border-gray-100 p-6 md:p-7 shadow-sm sticky top-24">
                            <h3 class="text-lg font-bold text-gray-900 pb-4 border-b border-gray-100">
                                Order Summary
                            </h3>

                            <div class="py-4 space-y-3 text-sm">
                                <div class="flex items-center justify-between text-gray-600">
                                    <span>Items Subtotal</span>
                                    <span class="font-medium text-gray-900">₹<span id="summary-subtotal">{{ number_format($subtotal, 2) }}</span></span>
                                </div>
                                <div class="flex items-center justify-between text-gray-600">
                                    <span>Estimated Shipping</span>
                                    <span class="inline-flex items-center text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">
                                        FREE
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-gray-600">
                                    <span>Taxes & Duties</span>
                                    <span class="text-xs text-gray-400">Included</span>
                                </div>
                            </div>

                            <div class="pt-4 border-t border-gray-100">
                                <div class="flex items-baseline justify-between mb-1">
                                    <span class="text-base font-bold text-gray-900">Total Payable</span>
                                    <span class="text-2xl font-black text-[#204d4f]">
                                        ₹<span id="summary-total">{{ number_format($subtotal, 2) }}</span>
                                    </span>
                                </div>
                                <p class="text-xs text-gray-400 mb-6">Inclusive of all taxes and shipping costs.</p>

                                {{-- COMPLETE ORDER BUTTON --}}
                                <a href="{{ route('customer.order') }}"
                                   id="btn-open-checkout"
                                   class="w-full py-4 px-6 bg-[#204d4f] hover:bg-[#1a3f41] text-white font-bold text-sm rounded-2xl shadow-md hover:shadow-lg transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer focus:outline-none group">
                                    <x-lucide-check-circle class="w-5 h-5 text-[#f4b942] transition-transform group-hover:scale-110" />
                                    <span>Complete Order</span>
                                    <x-lucide-arrow-right class="w-4 h-4 transition-transform group-hover:translate-x-1" />
                                </a>
                            </div>

                            {{-- Badges / Guarantees --}}
                            <div class="mt-6 pt-6 border-t border-gray-100 space-y-2.5 text-xs text-gray-500">
                                <div class="flex items-center gap-2.5">
                                    <x-lucide-shield-check class="w-4 h-4 text-[#204d4f] shrink-0" />
                                    <span>100% Safe & Secure Checkout</span>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <x-lucide-truck class="w-4 h-4 text-[#204d4f] shrink-0" />
                                    <span>Free delivery on all orders</span>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <x-lucide-refresh-cw class="w-4 h-4 text-[#204d4f] shrink-0" />
                                    <span>Easy returns and exchange policy</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CHECKOUT MODAL (Complete Order Flow) --}}
            <div id="checkout-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 overflow-y-auto">
                <div class="relative bg-white rounded-3xl shadow-2xl max-w-xl w-full my-8 overflow-hidden transform transition-all duration-200 scale-95 opacity-0"
                     id="checkout-modal-card">
                    
                    {{-- Modal Header --}}
                    <div class="px-6 py-5 bg-[#204d4f] text-white flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <x-lucide-shopping-cart class="w-5 h-5 text-[#f4b942]" />
                            <h3 class="text-lg font-bold">Complete Your Order</h3>
                        </div>
                        <button type="button"
                                id="btn-close-checkout"
                                class="text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition focus:outline-none cursor-pointer">
                            <x-lucide-x class="w-5 h-5" />
                        </button>
                    </div>

                    {{-- Modal Form --}}
                    <form id="checkout-form" class="p-6 md:p-7 space-y-4 max-h-[75vh] overflow-y-auto">
                        <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100 flex items-center justify-between">
                            <div>
                                <p class="text-xs text-gray-500">Order Summary</p>
                                <p class="text-sm font-semibold text-gray-900">
                                    <span id="modal-item-count">{{ $itemCount }}</span> items
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500">Total Payable</p>
                                <p class="text-lg font-bold text-[#204d4f]">
                                    ₹<span id="modal-total-amount">{{ number_format($subtotal, 2) }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="text-xs font-bold uppercase tracking-wider text-gray-400 pt-2">
                            Shipping Information
                        </div>

                        {{-- Name & Phone --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Full Name <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       name="shipping_name"
                                       required
                                       value="{{ auth()->user()?->name ?? '' }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition"
                                       placeholder="e.g. John Doe">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Phone Number <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       name="shipping_phone"
                                       required
                                       value="{{ auth()->user()?->phone ?? '' }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition"
                                       placeholder="e.g. 9876543210">
                            </div>
                        </div>

                        {{-- Shipping Address --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Street Address <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="shipping_address"
                                      rows="2"
                                      required
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition"
                                      placeholder="House / Flat No, Street, Landmark">{{ auth()->user()?->address ?? '' }}</textarea>
                        </div>

                        {{-- City, State, Postal Code, Country --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="col-span-1">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    City <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       name="shipping_city"
                                       required
                                       class="w-full px-3 py-2 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition"
                                       placeholder="City">
                            </div>
                            <div class="col-span-1">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    State <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       name="shipping_state"
                                       required
                                       class="w-full px-3 py-2 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition"
                                       placeholder="State">
                            </div>
                            <div class="col-span-1">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    PIN Code <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       name="shipping_postal_code"
                                       required
                                       class="w-full px-3 py-2 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition"
                                       placeholder="PIN">
                            </div>
                            <div class="col-span-1">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Country <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       name="shipping_country"
                                       required
                                       value="India"
                                       class="w-full px-3 py-2 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition">
                            </div>
                        </div>

                        {{-- Payment Method Selection --}}
                        <div class="pt-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-2">
                                Payment Method <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="payment-method-card flex items-center gap-3 p-3.5 border-2 border-[#204d4f] bg-[#204d4f]/5 rounded-2xl cursor-pointer transition">
                                    <input type="radio" name="payment_method" value="Cash on Delivery" checked class="text-[#204d4f] focus:ring-[#204d4f]">
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">Cash on Delivery</p>
                                        <p class="text-[11px] text-gray-500">Pay cash upon delivery</p>
                                    </div>
                                </label>
                                <label class="payment-method-card flex items-center gap-3 p-3.5 border-2 border-gray-200 hover:border-gray-300 rounded-2xl cursor-pointer transition">
                                    <input type="radio" name="payment_method" value="Online Payment" class="text-[#204d4f] focus:ring-[#204d4f]">
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">Online Payment</p>
                                        <p class="text-[11px] text-gray-500">UPI, Cards, NetBanking</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        {{-- Order Notes --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Order Notes (Optional)
                            </label>
                            <input type="text"
                                   name="notes"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition"
                                   placeholder="e.g. Leave package with neighbor">
                        </div>

                        {{-- Submit Button --}}
                        <div class="pt-4">
                            <button type="submit"
                                    id="btn-submit-order"
                                    class="w-full py-4 px-6 bg-[#204d4f] hover:bg-[#1a3f41] text-white font-bold text-sm rounded-2xl shadow-md transition duration-200 flex items-center justify-center gap-2 cursor-pointer focus:outline-none">
                                <x-lucide-check-circle class="w-5 h-5 text-[#f4b942]" />
                                <span id="submit-order-text">Place Order Now</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ORDER SUCCESS MODAL --}}
            <div id="order-success-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
                <div class="relative bg-white rounded-3xl shadow-2xl max-w-md w-full p-8 text-center animate-in fade-in zoom-in duration-200">
                    <div class="w-20 h-20 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-5 shadow-inner">
                        <x-lucide-check-circle class="w-10 h-10" />
                    </div>
                    
                    <h3 class="text-2xl font-bold text-gray-900 mb-1">Order Placed Successfully!</h3>
                    <p class="text-sm text-gray-500 mb-4">
                        Thank you for your purchase. We've received your order and are processing it.
                    </p>

                    <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100 mb-6 text-sm">
                        <p class="text-xs text-gray-400 uppercase tracking-wider mb-1">Order Reference</p>
                        <p id="success-order-number" class="text-base font-bold text-[#204d4f] select-all">ORD-XXXXXX</p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3">
                        <a href="{{ route('profile') }}"
                           class="flex-1 py-3 px-4 bg-[#204d4f] hover:bg-[#1a3f41] text-white text-xs font-semibold rounded-xl transition text-center shadow-xs">
                            View My Orders
                        </a>
                        <a href="{{ route('product') }}"
                           class="flex-1 py-3 px-4 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-semibold rounded-xl transition text-center">
                            Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        @endguest
    </div>

    {{-- Hidden Icon Templates --}}
    <div id="icon-templates" class="hidden" aria-hidden="true">
        <span id="tpl-icon-spinner">
            <svg class="animate-spin w-4 h-4 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </span>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const cartApiUrl = '{{ url('/api/cart') }}';
                const ordersApiUrl = '{{ url('/api/orders') }}';
                const spinnerTpl = document.getElementById('tpl-icon-spinner')?.innerHTML || '';

                const emptyState = document.getElementById('cart-empty-state');
                const cartContent = document.getElementById('cart-content');
                const totalCountEl = document.getElementById('cart-total-count');
                const countBadge = document.getElementById('cart-count-badge');
                const subtotalEl = document.getElementById('summary-subtotal');
                const totalEl = document.getElementById('summary-total');

                // Checkout modal elements
                const checkoutModal = document.getElementById('checkout-modal');
                const checkoutModalCard = document.getElementById('checkout-modal-card');
                const btnOpenCheckout = document.getElementById('btn-open-checkout');
                const btnCloseCheckout = document.getElementById('btn-close-checkout');
                const checkoutForm = document.getElementById('checkout-form');
                const btnSubmitOrder = document.getElementById('btn-submit-order');
                const submitOrderText = document.getElementById('submit-order-text');
                const modalItemCount = document.getElementById('modal-item-count');
                const modalTotalAmount = document.getElementById('modal-total-amount');

                // Success modal
                const successModal = document.getElementById('order-success-modal');
                const successOrderNumber = document.getElementById('success-order-number');

                // Format number as currency
                const formatCurrency = (val) => new Intl.NumberFormat('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(val);

                // Recalculate totals from current DOM rows
                const recalculateCart = () => {
                    const rows = document.querySelectorAll('.cart-item-row');
                    let sum = 0;
                    let count = rows.length;

                    rows.forEach(row => {
                        const unitPrice = parseFloat(row.dataset.unitPrice || 0);
                        const qty = parseInt(row.querySelector('.qty-display')?.textContent || 1, 10);
                        sum += unitPrice * qty;
                    });

                    const formatted = formatCurrency(sum);
                    if (subtotalEl) subtotalEl.textContent = formatted;
                    if (totalEl) totalEl.textContent = formatted;
                    if (modalTotalAmount) modalTotalAmount.textContent = formatted;
                    if (modalItemCount) modalItemCount.textContent = count;

                    if (totalCountEl) totalCountEl.textContent = count;
                    if (countBadge) {
                        countBadge.innerHTML = `<span id="cart-total-count">${count}</span> ${count === 1 ? 'item' : 'items'}`;
                    }

                    if (count === 0) {
                        if (cartContent) cartContent.classList.add('hidden');
                        if (emptyState) {
                            emptyState.classList.remove('hidden');
                            emptyState.classList.add('flex');
                        }
                    } else {
                        if (cartContent) cartContent.classList.remove('hidden');
                        if (emptyState) {
                            emptyState.classList.add('hidden');
                            emptyState.classList.remove('flex');
                        }
                    }
                };

                // Update item quantity on backend
                const updateQuantity = async (row, delta) => {
                    const cartId = row.dataset.cartId;
                    const stock = parseInt(row.dataset.stock || 99, 10);
                    const qtyDisplay = row.querySelector('.qty-display');
                    const decreaseBtn = row.querySelector('.qty-decrease-btn');
                    const increaseBtn = row.querySelector('.qty-increase-btn');
                    const lineTotalEl = row.querySelector('.line-total-amount');
                    const unitPrice = parseFloat(row.dataset.unitPrice || 0);

                    const currentQty = parseInt(qtyDisplay.textContent.trim(), 10);
                    const newQty = currentQty + delta;

                    if (newQty < 1 || newQty > stock) return;

                    // Disable buttons while processing
                    decreaseBtn.disabled = true;
                    increaseBtn.disabled = true;

                    try {
                        const response = await fetch(`${cartApiUrl}/${cartId}`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ quantity: newQty })
                        });

                        const data = await response.json();

                        if (response.ok && data.success) {
                            qtyDisplay.textContent = newQty;
                            const newLineTotal = unitPrice * newQty;
                            if (lineTotalEl) lineTotalEl.textContent = formatCurrency(newLineTotal);
                            recalculateCart();

                            decreaseBtn.disabled = newQty <= 1;
                            increaseBtn.disabled = newQty >= stock;
                        } else {
                            decreaseBtn.disabled = currentQty <= 1;
                            increaseBtn.disabled = currentQty >= stock;
                            window.showToast?.(data.message || 'Could not update quantity', 'error');
                        }
                    } catch (e) {
                        decreaseBtn.disabled = currentQty <= 1;
                        increaseBtn.disabled = currentQty >= stock;
                        window.showToast?.('Network error updating quantity', 'error');
                    }
                };

                // Remove item from cart
                const removeCartItem = async (row) => {
                    const cartId = row.dataset.cartId;
                    if (!cartId) return;

                    const removeBtn = row.querySelector('.remove-cart-btn');
                    if (removeBtn) {
                        removeBtn.disabled = true;
                        removeBtn.classList.add('opacity-50');
                    }

                    try {
                        const response = await fetch(`${cartApiUrl}/${cartId}`, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const data = await response.json();

                        if (response.ok && data.success) {
                            // Smooth fade-out animation
                            row.style.transition = 'all 0.25s ease-out';
                            row.style.opacity = '0';
                            row.style.transform = 'scale(0.95)';
                            setTimeout(() => {
                                row.remove();
                                recalculateCart();
                            }, 250);

                            // Update navbar cart badge
                            if (typeof window.updateNavbarCartBadge === 'function' && data.cart_count !== undefined) {
                                window.updateNavbarCartBadge(data.cart_count);
                            }
                            window.dispatchEvent(new CustomEvent('cart-updated', {
                                detail: { count: data.cart_count }
                            }));

                            window.showToast?.('Item removed from cart', 'info');
                        } else {
                            if (removeBtn) {
                                removeBtn.disabled = false;
                                removeBtn.classList.remove('opacity-50');
                            }
                            window.showToast?.(data.message || 'Could not remove item', 'error');
                        }
                    } catch (e) {
                        if (removeBtn) {
                            removeBtn.disabled = false;
                            removeBtn.classList.remove('opacity-50');
                        }
                        window.showToast?.('Network error removing item', 'error');
                    }
                };

                // Checkout Modal openers & closers
                const openCheckoutModal = () => {
                    const rows = document.querySelectorAll('.cart-item-row');
                    if (rows.length === 0) {
                        window.showToast?.('Your cart is empty', 'warning');
                        return;
                    }
                    recalculateCart();
                    checkoutModal.classList.remove('hidden');
                    setTimeout(() => {
                        checkoutModalCard.classList.remove('scale-95', 'opacity-0');
                        checkoutModalCard.classList.add('scale-100', 'opacity-100');
                    }, 10);
                };

                const closeCheckoutModal = () => {
                    checkoutModalCard.classList.remove('scale-100', 'opacity-100');
                    checkoutModalCard.classList.add('scale-95', 'opacity-0');
                    setTimeout(() => {
                        checkoutModal.classList.add('hidden');
                    }, 200);
                };

                if (btnOpenCheckout) btnOpenCheckout.addEventListener('click', openCheckoutModal);
                if (btnCloseCheckout) btnCloseCheckout.addEventListener('click', closeCheckoutModal);

                // Payment method visual selection
                document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
                    radio.addEventListener('change', () => {
                        document.querySelectorAll('.payment-method-card').forEach(card => {
                            card.classList.remove('border-[#204d4f]', 'bg-[#204d4f]/5');
                            card.classList.add('border-gray-200');
                        });
                        const activeCard = radio.closest('.payment-method-card');
                        if (activeCard) {
                            activeCard.classList.remove('border-gray-200');
                            activeCard.classList.add('border-[#204d4f]', 'bg-[#204d4f]/5');
                        }
                    });
                });

                // Checkout Form Submission (Complete Order)
                if (checkoutForm) {
                    checkoutForm.addEventListener('submit', async (e) => {
                        e.preventDefault();

                        const rows = document.querySelectorAll('.cart-item-row');
                        if (rows.length === 0) {
                            window.showToast?.('No items in cart to order', 'error');
                            return;
                        }

                        // Collect items matching OrderController::store schema
                        const items = Array.from(rows).map(row => {
                            const productId = parseInt(row.dataset.productId, 10);
                            const productName = row.dataset.productName || 'Product';
                            const qty = parseInt(row.querySelector('.qty-display')?.textContent || 1, 10);
                            const price = parseFloat(row.dataset.unitPrice || 0);
                            return {
                                product_id: productId,
                                product_name: productName,
                                quantity: qty,
                                price: price,
                                total_price: parseFloat((price * qty).toFixed(2))
                            };
                        });

                        const formData = new FormData(checkoutForm);
                        const orderPayload = {
                            shipping_name: formData.get('shipping_name'),
                            shipping_phone: formData.get('shipping_phone'),
                            shipping_address: formData.get('shipping_address'),
                            shipping_city: formData.get('shipping_city'),
                            shipping_state: formData.get('shipping_state'),
                            shipping_postal_code: formData.get('shipping_postal_code'),
                            shipping_country: formData.get('shipping_country') || 'India',
                            payment_method: formData.get('payment_method') || 'Cash on Delivery',
                            notes: formData.get('notes') || null,
                            discount: 0,
                            shipping_cost: 0,
                            tax: 0,
                            items: items
                        };

                        btnSubmitOrder.disabled = true;
                        btnSubmitOrder.classList.add('opacity-80', 'cursor-not-allowed');
                        submitOrderText.innerHTML = `${spinnerTpl} <span>Placing Order...</span>`;

                        try {
                            const response = await fetch(ordersApiUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest'
                                },
                                body: JSON.stringify(orderPayload)
                            });

                            const data = await response.json();

                            if (response.ok && data.success) {
                                closeCheckoutModal();

                                // Remove all items from UI
                                rows.forEach(r => r.remove());
                                recalculateCart();

                                // Update navbar cart badge to 0
                                if (typeof window.updateNavbarCartBadge === 'function') {
                                    window.updateNavbarCartBadge(0);
                                }
                                window.dispatchEvent(new CustomEvent('cart-updated', {
                                    detail: { count: 0 }
                                }));

                                // Show success confirmation modal
                                if (successOrderNumber && data.data) {
                                    successOrderNumber.textContent = data.data.order_number || 'ORD-COMPLETED';
                                }
                                if (successModal) {
                                    successModal.classList.remove('hidden');
                                }

                                window.showToast?.('Order placed successfully!', 'success');
                            } else {
                                btnSubmitOrder.disabled = false;
                                btnSubmitOrder.classList.remove('opacity-80', 'cursor-not-allowed');
                                submitOrderText.textContent = 'Place Order Now';
                                
                                const msg = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Failed to place order');
                                window.showToast?.(msg, 'error');
                            }
                        } catch (err) {
                            btnSubmitOrder.disabled = false;
                            btnSubmitOrder.classList.remove('opacity-80', 'cursor-not-allowed');
                            submitOrderText.textContent = 'Place Order Now';
                            window.showToast?.('Network error placing order. Please try again.', 'error');
                        }
                    });
                }

                // Global click delegation for cart buttons
                document.addEventListener('click', (e) => {
                    const decBtn = e.target.closest('.qty-decrease-btn');
                    if (decBtn && !decBtn.disabled) {
                        e.preventDefault();
                        const row = decBtn.closest('.cart-item-row');
                        if (row) updateQuantity(row, -1);
                        return;
                    }

                    const incBtn = e.target.closest('.qty-increase-btn');
                    if (incBtn && !incBtn.disabled) {
                        e.preventDefault();
                        const row = incBtn.closest('.cart-item-row');
                        if (row) updateQuantity(row, 1);
                        return;
                    }

                    const removeBtn = e.target.closest('.remove-cart-btn');
                    if (removeBtn && !removeBtn.disabled) {
                        e.preventDefault();
                        const row = removeBtn.closest('.cart-item-row');
                        if (row) removeCartItem(row);
                        return;
                    }
                });
            });
        </script>
    @endpush
@endsection

