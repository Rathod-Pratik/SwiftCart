<div id="product-list" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 m-auto px-4 py-10 sm:px-6 md:px-20">
    <div id="empty" class="col-span-full flex justify-center items-center h-[50vh] text-gray-500 text-lg">
        No products found.
    </div>
</div>
<div id="product-loading" class="rounded-xl bg-white p-8 shadow-sm min-h-[60vh] justify-center flex items-center">
    <x-loading />
</div>

{{-- Hidden Icon Templates rendered via Blade Lucide Icons package --}}
<div id="icon-templates" class="hidden" aria-hidden="true">
    <span id="tpl-icon-heart"><x-lucide-heart class="wishlist-icon w-5 h-5 transition-colors duration-200" /></span>
    <span id="tpl-icon-cart"><x-lucide-shopping-cart class="cart-icon w-5 h-5" /></span>
    <span id="tpl-icon-check"><x-lucide-check class="w-5 h-5" /></span>
</div>
@push('scripts')
    <script>
        const apiUrl = @json(url('/api/products'));
        const cartApiUrl = @json(url('/api/cart'));
        const wishlistApiUrl = @json(url('/api/wishlists'));
        const loginUrl = @json(route('login'));
        const isAuthenticated = @json(auth()->check());
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

        const empty = document.getElementById('empty');
        const list = document.getElementById('product-list');
        const loading = document.getElementById("product-loading");

        const heartTpl = document.getElementById('tpl-icon-heart')?.innerHTML || '';
        const cartTpl = document.getElementById('tpl-icon-cart')?.innerHTML || '';
        const checkTpl = document.getElementById('tpl-icon-check')?.innerHTML || '';

        let userWishlistProductIds = new Set();

        const setWishlistButtonState = (button, isWishlisted) => {
            if (!button) return;
            const svg = button.querySelector('svg');
            if (!svg) return;
            if (isWishlisted) {
                svg.setAttribute('fill', '#ef4444');
                svg.classList.add('text-red-500', 'fill-red-500');
                button.classList.add('text-red-500');
                button.classList.remove('text-gray-400');
                button.setAttribute('title', 'Remove from Wishlist');
                button.setAttribute('aria-label', 'Remove from Wishlist');
            } else {
                svg.setAttribute('fill', 'none');
                svg.classList.remove('text-red-500', 'fill-red-500');
                button.classList.remove('text-red-500');
                button.classList.add('text-gray-400');
                button.setAttribute('title', 'Add to Wishlist');
                button.setAttribute('aria-label', 'Add to Wishlist');
            }
        };

        const resolveImageUrl = async (keyOrUrl) => {
            if (!keyOrUrl || keyOrUrl.startsWith('http://') || keyOrUrl.startsWith('https://')) return keyOrUrl || '';
            try {
                const response = await fetch(`/api/s3/sign?key=${encodeURIComponent(keyOrUrl)}`, {
                    headers: { Accept: 'application/json' }
                });
                if (response.ok) return (await response.json()).url || keyOrUrl;
            } catch {}
            return keyOrUrl;
        };

        const loadUserWishlist = async () => {
            if (!isAuthenticated) return;
            try {
                const response = await fetch(`${wishlistApiUrl}?per_page=100`, {
                    headers: { Accept: 'application/json' }
                });
                if (response.ok) {
                    const payload = await response.json();
                    const items = payload.data?.data || payload.data || [];
                    userWishlistProductIds = new Set(items.map(item => Number(item.product_id)));

                    document.querySelectorAll('.wishlist-btn').forEach(btn => {
                        const pid = Number(btn.dataset.productId);
                        if (userWishlistProductIds.has(pid)) {
                            setWishlistButtonState(btn, true);
                        }
                    });
                }
            } catch (e) {}
        };

        const renderProducts = (items, meta) => {
            list.innerHTML = '';
            if (items.length === 0) {
                empty.classList.remove('hidden');
                loading.classList.add('hidden');
                return;
            }
            empty.classList.add('hidden');
            loading.classList.add('hidden');

            items.forEach(item => {
                const productCard = document.createElement('div');
                productCard.className = 'rounded-2xl shadow-md bg-white relative overflow-hidden transition-all duration-200 hover:shadow-lg flex flex-col justify-between';

                const isInWishlist = userWishlistProductIds.has(Number(item.id));
                const productName = item.name || item.product_name || 'Product';
                const formattedPrice = new Intl.NumberFormat().format(item.price || 0);

                productCard.innerHTML = `
                    <div>
                        ${item.discount > 0 ? `<div class="absolute top-3 left-3 bg-teal-600 text-white text-xs px-2 py-0.5 rounded-full font-medium">-${item.discount}%</div>` : ''}
                        
                        <button type="button"
                                class="wishlist-btn absolute top-3 right-3 text-gray-400 hover:text-red-500 focus:outline-none transition p-1.5 rounded-full hover:bg-gray-100"
                                data-product-id="${item.id}"
                                title="Add to Wishlist"
                                aria-label="Add to Wishlist">
                            <span class="cursor-pointer flex items-center justify-center">
                                ${heartTpl}
                            </span>
                        </button>

                        <a href="/productdetails?productId=${item.id}" class="block">
                            <img alt="${productName}" src="/images/placeholder.png" class="w-full h-44 object-contain mt-6 mb-4 px-2">
                        </a>
                    </div>

                    <div class="bg-[#234445] text-white px-4 py-3 rounded-b-2xl flex items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-medium truncate" title="${productName}">${productName}</h3>
                            <p class="text-xs mt-1 text-gray-200">₹${formattedPrice}</p>
                        </div>
                        <button type="button"
                                class="add-to-cart-btn cursor-pointer shrink-0 w-10 h-10 flex items-center justify-center bg-white text-[#234445] rounded-full hover:bg-gray-100 transition shadow-sm focus:outline-none"
                                data-product-id="${item.id}"
                                title="Add to Cart"
                                aria-label="Add to Cart">
                            ${cartTpl}
                        </button>
                    </div>
                `;

                // Set initial wishlist visual state if already wishlisted
                const wishlistBtn = productCard.querySelector('.wishlist-btn');
                if (isInWishlist && wishlistBtn) {
                    setWishlistButtonState(wishlistBtn, true);
                }

                // Resolve S3 image URL
                const imgElement = productCard.querySelector('img');
                const imageKey = Array.isArray(item.image) ? item.image[0] : item.image;
                if (typeof window.setS3ImgSrc === 'function') {
                    window.setS3ImgSrc(imgElement, imageKey, '/images/placeholder.png');
                } else {
                    resolveImageUrl(imageKey).then(url => {
                        if (url) imgElement.src = url;
                    });
                }

                // Add to Wishlist click listener
                if (wishlistBtn) {
                    wishlistBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        addToWishList(item.id, wishlistBtn);
                    });
                }

                // Add to Cart click listener
                const cartBtn = productCard.querySelector('.add-to-cart-btn');
                if (cartBtn) {
                    cartBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        addToCart(item.id, cartBtn);
                    });
                }

                list.appendChild(productCard);
            });
        };

        const addToCart = async (productId, button = null) => {
            if (!productId || isNaN(productId)) return;

            if (!isAuthenticated) {
                window.showToast?.('Please log in to add items to your cart.', 'warning');
                setTimeout(() => {
                    window.location.href = `${loginUrl}?redirect=${encodeURIComponent(window.location.pathname)}`;
                }, 1200);
                return;
            }

            if (button) {
                button.disabled = true;
                button.classList.add('opacity-75', 'cursor-not-allowed');
            }

            try {
                const response = await fetch(cartApiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        product_id: Number(productId),
                        quantity: 1
                    })
                });

                const payload = await response.json();

                if (response.ok && payload.success) {
                    window.showToast?.(payload.message || 'Item added to cart successfully!', 'success');

                    // Update customer navbar badge
                    if (typeof payload.cart_count === 'number') {
                        window.updateNavbarCartBadge?.(payload.cart_count);
                    } else {
                        window.incrementNavbarCartBadge?.(1);
                    }
                    window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: payload.cart_count } }));

                    // Brief visual feedback on button using Lucide check icon
                    if (button) {
                        button.classList.add('!bg-emerald-500', '!text-white');
                        const originalHtml = button.innerHTML;
                        button.innerHTML = checkTpl || originalHtml;
                        setTimeout(() => {
                            button.classList.remove('!bg-emerald-500', '!text-white');
                            button.innerHTML = originalHtml;
                        }, 1000);
                    }
                } else if (response.status === 409) {
                    window.showToast?.(payload.message || 'Item is already in your cart.', 'info');
                    if (typeof payload.cart_count === 'number') {
                        window.updateNavbarCartBadge?.(payload.cart_count);
                    }
                } else if (response.status === 401) {
                    window.showToast?.('Please log in to add items to your cart.', 'warning');
                    setTimeout(() => {
                        window.location.href = loginUrl;
                    }, 1200);
                } else {
                    window.showToast?.(payload.message || 'Unable to add item to cart.', 'error');
                }
            } catch (error) {
                window.showToast?.('An error occurred while adding item to cart.', 'error');
            } finally {
                if (button) {
                    button.disabled = false;
                    button.classList.remove('opacity-75', 'cursor-not-allowed');
                }
            }
        };

        const addToWishList = async (productId, button = null) => {
            if (!productId || isNaN(productId)) return;

            if (!isAuthenticated) {
                window.showToast?.('Please log in to manage your wishlist.', 'warning');
                setTimeout(() => {
                    window.location.href = `${loginUrl}?redirect=${encodeURIComponent(window.location.pathname)}`;
                }, 1200);
                return;
            }

            if (button) {
                button.disabled = true;
                button.classList.add('opacity-75', 'cursor-not-allowed');
            }

            try {
                const response = await fetch(`${wishlistApiUrl}/toggle`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        product_id: Number(productId)
                    })
                });

                const payload = await response.json();

                if (response.ok && payload.success) {
                    if (payload.action === 'removed' || payload.is_wishlisted === false) {
                        userWishlistProductIds.delete(Number(productId));
                        if (button) {
                            setWishlistButtonState(button, false);
                        }
                        window.showToast?.(payload.message || 'Item removed from wishlist', 'info');
                    } else {
                        userWishlistProductIds.add(Number(productId));
                        if (button) {
                            setWishlistButtonState(button, true);
                        }
                        window.showToast?.(payload.message || 'Item added to wishlist successfully!', 'success');
                    }

                    // Update customer navbar badge
                    if (typeof payload.wishlist_count === 'number') {
                        window.updateNavbarWishlistBadge?.(payload.wishlist_count);
                    }
                    window.dispatchEvent(new CustomEvent('wishlist-updated', { detail: { count: payload.wishlist_count } }));
                } else if (response.status === 401) {
                    window.showToast?.('Please log in to manage your wishlist.', 'warning');
                    setTimeout(() => {
                        window.location.href = loginUrl;
                    }, 1200);
                } else {
                    window.showToast?.(payload.message || 'Unable to update wishlist.', 'error');
                }
            } catch (error) {
                window.showToast?.('An error occurred while updating wishlist.', 'error');
            } finally {
                if (button) {
                    button.disabled = false;
                    button.classList.remove('opacity-75', 'cursor-not-allowed');
                }
            }
        };

        // Also expose alias with lowercase 'l' in addToWishlist if invoked externally
        window.addToCart = addToCart;
        window.addToWishList = addToWishList;
        window.addToWishlist = addToWishList;

        const loadProducts = async (page = 1) => {
            empty.classList.add('hidden');
            loading.classList.remove('hidden');

            const params = new URLSearchParams({
                page,
                per_page: 10
            });
            try {
                const response = await fetch(`${apiUrl}?${params}`, {
                    headers: {
                        Accept: 'application/json'
                    }
                });
                const payload = await response.json();
                if (!response.ok || !payload.success) throw new Error(payload.message ||
                    'Unable to load products.');
                const items = payload.data?.data ?? [];
                const meta = payload.data ?? {
                    total: items.length,
                    current_page: 1,
                    last_page: 1
                };
                renderProducts(items, meta);
            } catch (error) {
                list.innerHTML = '';
                empty.classList.remove('hidden');
                loading.classList.add('hidden');
            }
        };

        loadUserWishlist();
        loadProducts();
    </script>
@endpush
