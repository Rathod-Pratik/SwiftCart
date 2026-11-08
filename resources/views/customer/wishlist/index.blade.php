@extends('layouts.app')
@section('title', 'My Wishlist - SwiftCart')
@section('content')
    <x-header>My Wishlist</x-header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 min-h-[60vh]">
        @guest
            {{-- Guest State --}}
            <div class="rounded-3xl bg-white border border-gray-100 p-10 md:p-14 text-center max-w-lg mx-auto shadow-sm my-8">
                <div class="w-20 h-20 bg-amber-50 text-[#d09523] rounded-full flex items-center justify-center mx-auto mb-5 shadow-inner">
                    <x-lucide-heart class="w-10 h-10" />
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Sign In to View Your Wishlist</h2>
                <p class="text-gray-500 text-sm mb-6 leading-relaxed">
                    Save items you love, track stock availability, and access your wishlist across all your devices.
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a href="{{ route('login') }}?redirect={{ urlencode('/wishlist') }}"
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
                $itemCount = $wishlistItems->count();
            @endphp

            {{-- Wishlist Toolbar --}}
            <div id="wishlist-toolbar" class="{{ $itemCount > 0 ? 'flex' : 'hidden' }} flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-6 mb-8 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <h2 class="text-xl md:text-2xl font-bold text-gray-900">Saved Items</h2>
                    <span id="wishlist-count-badge" class="px-3 py-1 text-xs font-semibold rounded-full bg-[#204d4f]/10 text-[#204d4f]">
                        <span id="wishlist-total-count">{{ $itemCount }}</span> {{ $itemCount === 1 ? 'item' : 'items' }}
                    </span>
                </div>
                <a href="{{ route('product') }}"
                   class="inline-flex items-center gap-2 text-sm font-medium text-[#204d4f] hover:text-[#1a3f41] transition group">
                    <x-lucide-arrow-left class="w-4 h-4 transition-transform group-hover:-translate-x-1" />
                    <span>Continue Shopping</span>
                </a>
            </div>

            {{-- Empty Wishlist State --}}
            <div id="wishlist-empty-state" class="{{ $itemCount === 0 ? 'flex' : 'hidden' }} flex-col items-center justify-center rounded-3xl bg-white border border-gray-100 p-10 md:p-14 text-center max-w-lg mx-auto shadow-sm my-8">
                <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center mx-auto mb-5 shadow-inner">
                    <x-lucide-heart class="w-10 h-10" />
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Your Wishlist is Empty</h2>
                <p class="text-gray-500 text-sm mb-6 leading-relaxed">
                    You haven't saved any items to your wishlist yet. Explore our products and tap the heart icon on any item you love!
                </p>
                <a href="{{ route('product') }}"
                   class="inline-flex items-center gap-2 px-6 py-3 bg-[#204d4f] hover:bg-[#1a3f41] text-white text-sm font-semibold rounded-xl transition duration-200 shadow-sm group">
                    <x-lucide-shopping-bag class="w-4 h-4 transition-transform group-hover:scale-110" />
                    <span>Explore Products</span>
                    <x-lucide-arrow-right class="w-4 h-4 transition-transform group-hover:translate-x-1" />
                </a>
            </div>

            {{-- Wishlist Items Grid --}}
            <div id="wishlist-grid" class="{{ $itemCount > 0 ? 'grid' : 'hidden' }} grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                @foreach ($wishlistItems as $item)
                    @php
                        $product = $item->product;
                        if (! $product) {
                            continue;
                        }
                        $rawImage = $product->image;
                        $imageKey = is_array($rawImage) ? ($rawImage[0] ?? '') : $rawImage;
                        $hasDiscount = (float) $product->discount > 0;
                        $discountedPrice = $hasDiscount
                            ? (float) $product->price - ((float) $product->price * ((float) $product->discount / 100))
                            : (float) $product->price;
                        $inStock = (int) ($product->stock ?? 0) > 0;
                    @endphp

                    <div class="wishlist-card relative bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-lg transition-all duration-300 flex flex-col justify-between overflow-hidden group"
                         data-product-id="{{ $product->id }}"
                         data-wishlist-id="{{ $item->id }}">
                        
                        {{-- Top Action / Badges --}}
                        <div class="relative">
                            @if ($hasDiscount)
                                <div class="absolute top-3 left-3 z-10 bg-teal-600 text-white text-xs px-2.5 py-1 rounded-full font-semibold shadow-sm">
                                    -{{ (int) $product->discount }}%
                                </div>
                            @endif

                            {{-- Remove Button --}}
                            <button type="button"
                                    class="remove-wishlist-btn absolute top-3 right-3 z-10 flex items-center justify-center w-8 h-8 rounded-full bg-white/90 hover:bg-rose-50 text-gray-400 hover:text-rose-600 shadow-sm border border-gray-100 transition-colors focus:outline-none cursor-pointer"
                                    data-product-id="{{ $product->id }}"
                                    data-wishlist-id="{{ $item->id }}"
                                    title="Remove from wishlist"
                                    aria-label="Remove from wishlist">
                                <x-lucide-trash-2 class="w-4 h-4" />
                            </button>

                            {{-- Product Image --}}
                            <a href="{{ url('/productdetails?productId=' . $product->id) }}"
                               class="block p-4 bg-gray-50/60 rounded-t-2xl flex items-center justify-center h-52 overflow-hidden group-hover:bg-gray-50 transition-colors">
                                <img src="{{ asset('images/placeholder.png') }}"
                                     data-s3-key="{{ $imageKey }}"
                                     data-s3-auto="true"
                                     alt="{{ $product->name }}"
                                     class="s3-img max-h-44 w-full object-contain group-hover:scale-105 transition-transform duration-300"
                                     onerror="this.src='{{ asset('images/placeholder.png') }}'" />
                            </a>
                        </div>

                        {{-- Product Info & Action --}}
                        <div class="p-4 flex flex-col flex-1 justify-between">
                            <div>
                                @if ($product->category)
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">
                                        {{ $product->category->name }}
                                    </p>
                                @endif

                                <h3 class="text-sm font-semibold text-gray-900 group-hover:text-[#204d4f] transition-colors truncate"
                                    title="{{ $product->name }}">
                                    <a href="{{ url('/productdetails?productId=' . $product->id) }}">
                                        {{ $product->name }}
                                    </a>
                                </h3>

                                <div class="mt-2 flex items-baseline gap-2">
                                    <span class="text-base font-bold text-[#204d4f]">
                                        ₹{{ number_format($discountedPrice, 2) }}
                                    </span>
                                    @if ($hasDiscount)
                                        <span class="text-xs text-gray-400 line-through">
                                            ₹{{ number_format((float) $product->price, 2) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-2.5">
                                    @if ($inStock)
                                        <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            In Stock
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            Out of Stock
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Card Footer Action --}}
                            <div class="mt-4 pt-3 border-t border-gray-100">
                                <button type="button"
                                        class="add-to-cart-btn w-full py-2.5 px-4 rounded-xl text-xs font-semibold flex items-center justify-center gap-2 transition duration-200 shadow-xs focus:outline-none {{ $inStock ? 'bg-[#204d4f] hover:bg-[#1a3f41] text-white cursor-pointer' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }}"
                                        data-product-id="{{ $product->id }}"
                                        {{ ! $inStock ? 'disabled' : '' }}>
                                    <x-lucide-shopping-cart class="w-4 h-4 cart-icon" />
                                    <span class="btn-text">{{ $inStock ? 'Add to Cart' : 'Out of Stock' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endguest
    </div>

    {{-- Hidden Icon Templates --}}
    <div id="icon-templates" class="hidden" aria-hidden="true">
        <span id="tpl-icon-cart"><x-lucide-shopping-cart class="w-4 h-4 cart-icon" /></span>
        <span id="tpl-icon-check"><x-lucide-check class="w-4 h-4" /></span>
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
                const wishlistApiUrl = '{{ url('/api/wishlists') }}';

                const cartTpl = document.getElementById('tpl-icon-cart')?.innerHTML || '';
                const checkTpl = document.getElementById('tpl-icon-check')?.innerHTML || '';
                const spinnerTpl = document.getElementById('tpl-icon-spinner')?.innerHTML || '';

                const toolbar = document.getElementById('wishlist-toolbar');
                const emptyState = document.getElementById('wishlist-empty-state');
                const grid = document.getElementById('wishlist-grid');
                const countBadge = document.getElementById('wishlist-count-badge');
                const totalCountEl = document.getElementById('wishlist-total-count');

                // Resolve any S3 images that haven't been resolved yet
                const resolveS3Images = () => {
                    const imgs = document.querySelectorAll('img[data-s3-key]');
                    imgs.forEach(img => {
                        const key = img.dataset.s3Key;
                        if (!key || img.src.includes('s3') || (img.src && !img.src.includes('placeholder.png'))) return;
                        if (typeof window.setS3ImgSrc === 'function') {
                            window.setS3ImgSrc(img, key, '{{ asset('images/placeholder.png') }}');
                        }
                    });
                };
                resolveS3Images();

                // Update total item count and empty state UI
                const updateItemCount = (newCount) => {
                    if (totalCountEl) totalCountEl.textContent = newCount;
                    if (countBadge) {
                        countBadge.innerHTML = `<span id="wishlist-total-count">${newCount}</span> ${newCount === 1 ? 'item' : 'items'}`;
                    }

                    if (newCount <= 0) {
                        if (toolbar) toolbar.classList.add('hidden');
                        if (grid) grid.classList.add('hidden');
                        if (emptyState) {
                            emptyState.classList.remove('hidden');
                            emptyState.classList.add('flex');
                        }
                    } else {
                        if (toolbar) toolbar.classList.remove('hidden');
                        if (grid) grid.classList.remove('hidden');
                        if (emptyState) {
                            emptyState.classList.add('hidden');
                            emptyState.classList.remove('flex');
                        }
                    }
                };

                // Remove from Wishlist handler
                const handleRemoveFromWishlist = async (button) => {
                    const productId = button.dataset.productId;
                    if (!productId) return;

                    const card = button.closest('.wishlist-card');
                    button.disabled = true;
                    button.classList.add('opacity-50', 'cursor-not-allowed');

                    try {
                        const response = await fetch(`${wishlistApiUrl}/product/${productId}`, {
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
                            // Smooth remove animation
                            if (card) {
                                card.style.transition = 'all 0.25s ease-out';
                                card.style.opacity = '0';
                                card.style.transform = 'scale(0.95)';
                                setTimeout(() => {
                                    card.remove();
                                    const remainingCards = document.querySelectorAll('.wishlist-card').length;
                                    updateItemCount(remainingCards);
                                }, 250);
                            }

                            // Update navbar wishlist count
                            if (typeof window.updateNavbarWishlistBadge === 'function') {
                                window.updateNavbarWishlistBadge(data.wishlist_count);
                            }
                            window.dispatchEvent(new CustomEvent('wishlist-updated', {
                                detail: { count: data.wishlist_count }
                            }));

                            window.showToast?.('Item removed from wishlist', 'info');
                        } else {
                            button.disabled = false;
                            button.classList.remove('opacity-50', 'cursor-not-allowed');
                            window.showToast?.(data.message || 'Failed to remove item', 'error');
                        }
                    } catch (error) {
                        button.disabled = false;
                        button.classList.remove('opacity-50', 'cursor-not-allowed');
                        window.showToast?.('Network error occurred. Please try again.', 'error');
                    }
                };

                // Add to Cart handler
                const handleAddToCart = async (button) => {
                    const productId = button.dataset.productId;
                    if (!productId) return;

                    const originalContent = button.innerHTML;
                    button.disabled = true;
                    button.classList.add('opacity-80', 'cursor-not-allowed');
                    button.innerHTML = `${spinnerTpl} <span>Adding...</span>`;

                    try {
                        const response = await fetch(cartApiUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                product_id: Number(productId),
                                quantity: 1
                            })
                        });

                        const data = await response.json();

                        if (response.ok && data.success) {
                            // Update navbar cart badge
                            if (typeof window.updateNavbarCartBadge === 'function' && data.cart_count !== undefined) {
                                window.updateNavbarCartBadge(data.cart_count);
                            } else if (typeof window.incrementNavbarCartBadge === 'function') {
                                window.incrementNavbarCartBadge();
                            }

                            window.dispatchEvent(new CustomEvent('cart-updated', {
                                detail: { count: data.cart_count }
                            }));

                            // Temporary success state on button
                            button.innerHTML = `${checkTpl} <span>Added!</span>`;
                            button.classList.remove('bg-[#204d4f]', 'hover:bg-[#1a3f41]');
                            button.classList.add('bg-emerald-600', 'text-white');

                            window.showToast?.('Item added to cart successfully!', 'success');

                            setTimeout(() => {
                                button.innerHTML = originalContent;
                                button.classList.remove('bg-emerald-600', 'opacity-80', 'cursor-not-allowed');
                                button.classList.add('bg-[#204d4f]', 'hover:bg-[#1a3f41]');
                                button.disabled = false;
                            }, 1500);
                        } else if (response.status === 409) {
                            button.innerHTML = originalContent;
                            button.classList.remove('opacity-80', 'cursor-not-allowed');
                            button.disabled = false;
                            window.showToast?.(data.message || 'Item is already in your cart', 'info');
                        } else {
                            button.innerHTML = originalContent;
                            button.classList.remove('opacity-80', 'cursor-not-allowed');
                            button.disabled = false;
                            window.showToast?.(data.message || 'Failed to add item to cart', 'error');
                        }
                    } catch (error) {
                        button.innerHTML = originalContent;
                        button.classList.remove('opacity-80', 'cursor-not-allowed');
                        button.disabled = false;
                        window.showToast?.('Network error occurred. Please try again.', 'error');
                    }
                };

                // Delegate event listeners for remove and add to cart buttons
                document.addEventListener('click', (e) => {
                    const removeBtn = e.target.closest('.remove-wishlist-btn');
                    if (removeBtn) {
                        e.preventDefault();
                        e.stopPropagation();
                        handleRemoveFromWishlist(removeBtn);
                        return;
                    }

                    const cartBtn = e.target.closest('.add-to-cart-btn');
                    if (cartBtn && !cartBtn.disabled) {
                        e.preventDefault();
                        e.stopPropagation();
                        handleAddToCart(cartBtn);
                        return;
                    }
                });
            });
        </script>
    @endpush
@endsection
