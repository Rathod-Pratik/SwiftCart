@extends('layouts.app')
@section('title', 'Checkout - SwiftCart')

@section('content')
    <x-header>Checkout</x-header>

    <div class="w-full max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-10 xl:px-12 py-8 sm:py-10 min-h-[70vh]">
        @php
            $hasItems = $cartItems->isNotEmpty() || $confirmedOrder !== null;
            $user = auth()->user();
            $latestOrder = $latestOrder ?? ($user ? \App\Models\Order::where('user_id', $user->id)->latest()->first() : null);

            // Default profile information for Delivery Details
            $defaultName = old('shipping_name', $user?->name ?? '');
            $defaultEmail = old('shipping_email', $user?->email ?? '');
            $defaultPhone = old('shipping_phone', $user?->phone ?: ($latestOrder?->shipping_phone ?? ''));
            $defaultAddress = old('shipping_address', $user?->address ?: ($latestOrder?->shipping_address ?? ''));
            $defaultCity = old('shipping_city', $latestOrder?->shipping_city ?? '');
            $defaultState = old('shipping_state', $latestOrder?->shipping_state ?? '');
            $defaultPincode = old('shipping_postal_code', $latestOrder?->shipping_postal_code ?? '');

            // Fallback parsing of pincode, city, state from $user->address if missing
            if (empty($defaultPincode) && !empty($defaultAddress) && preg_match('/\b([1-9][0-9]{5})\b/', $defaultAddress, $pinMatches)) {
                $defaultPincode = $pinMatches[1];
            }
            if ((empty($defaultCity) || empty($defaultState)) && !empty($defaultAddress)) {
                $addressParts = array_values(array_filter(array_map('trim', explode(',', $defaultAddress))));
                if (count($addressParts) >= 2) {
                    $lastPart = $addressParts[count($addressParts) - 1];
                    $cleanState = trim(preg_replace('/\b[1-9][0-9]{5}\b/', '', $lastPart));
                    if (empty($defaultState) && !empty($cleanState)) {
                        $defaultState = $cleanState;
                    }
                    if (count($addressParts) >= 3) {
                        $cityPart = $addressParts[count($addressParts) - 2];
                        if (empty($defaultCity) && !empty($cityPart)) {
                            $defaultCity = $cityPart;
                        }
                    }
                }
            }

            // Calculate totals from cart
            $subtotal = 0;
            $totalSavings = 0;
            $itemsCount = 0;

            if ($confirmedOrder) {
                $subtotal = (float) $confirmedOrder->subtotal;
                $finalTotal = (float) $confirmedOrder->total_amount;
                $itemsCount = $confirmedOrder->items->sum('quantity');
            } else {
                foreach ($cartItems as $item) {
                    $p = $item->product;
                    if ($p) {
                        $qty = (int) $item->quantity;
                        $itemsCount += $qty;
                        $originalPrice = (float) $p->price;
                        $hasDiscount = (float) $p->discount > 0;
                        $unitPrice = $hasDiscount
                            ? $originalPrice - ($originalPrice * ((float) $p->discount / 100))
                            : $originalPrice;
                        
                        $subtotal += $unitPrice * $qty;
                        if ($hasDiscount) {
                            $totalSavings += ($originalPrice - $unitPrice) * $qty;
                        }
                    }
                }
                $finalTotal = $subtotal;
            }

            $jsCartItems = $cartItems->map(function ($item) {
                $p = $item->product;
                $origPrice = (float) ($p?->price ?? 0);
                $disc = (float) ($p?->discount ?? 0);
                $unitP = $disc > 0
                    ? $origPrice - ($origPrice * ($disc / 100))
                    : $origPrice;
                $rawImg = $p?->image;

                return [
                    'product_id' => $item->product_id,
                    'name' => $p?->name ?? 'Product',
                    'quantity' => (int) $item->quantity,
                    'price' => round($unitP, 2),
                    'original_price' => round($origPrice, 2),
                    'image' => is_array($rawImg) ? ($rawImg[0] ?? '') : ($rawImg ?? ''),
                ];
            })->values();
        @endphp

        @if (! $hasItems)
            {{-- Empty Cart Guard --}}
            <div class="rounded-3xl bg-white border border-gray-100 p-10 md:p-14 text-center max-w-lg mx-auto shadow-sm my-8">
                <div class="w-20 h-20 bg-amber-50 text-[#d09523] rounded-full flex items-center justify-center mx-auto mb-5 shadow-inner">
                    <x-lucide-shopping-cart class="w-10 h-10" />
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Your Cart is Empty</h2>
                <p class="text-gray-500 text-sm mb-6 leading-relaxed">
                    You don't have any items in your cart to checkout. Explore our collection and add your favorite items!
                </p>
                <a href="{{ route('product') }}"
                   class="inline-flex items-center gap-2 px-6 py-3.5 bg-[#204d4f] hover:bg-[#1a3f41] text-white text-sm font-semibold rounded-xl transition duration-200 shadow-sm group">
                    <x-lucide-shopping-bag class="w-4 h-4 transition-transform group-hover:scale-110" />
                    <span>Explore Products</span>
                    <x-lucide-arrow-right class="w-4 h-4 transition-transform group-hover:translate-x-1" />
                </a>
            </div>
        @else
            {{-- Stepper Progress Bar with Spaced Line Segments --}}
            <div id="checkout-stepper-container" class="mb-12 {{ $confirmedOrder ? 'hidden' : 'block' }}">
                <div class="w-full max-w-4xl mx-auto px-2 sm:px-6">
                    <div class="flex items-start justify-between">

                        {{-- Step 1 Indicator --}}
                        <div class="step-indicator flex flex-col items-center shrink-0" data-step="1">
                            <div class="step-bubble w-11 h-11 sm:w-12 sm:h-12 rounded-full flex items-center justify-center bg-[#204d4f] text-white border-2 border-[#204d4f] ring-4 ring-[#204d4f]/20 shadow-xs transition-all duration-300">
                                <span class="step-number text-sm font-bold">1</span>
                                <x-lucide-check class="step-check w-5 h-5 hidden" />
                            </div>
                            <span class="step-label mt-2.5 text-xs sm:text-sm font-semibold text-[#204d4f]">Delivery</span>
                        </div>

                        {{-- Connecting Line 1 (Between Step 1 & Step 2) with spacing --}}
                        <div class="flex-1 mx-2 sm:mx-3 mt-5.5 sm:mt-6 h-[2px] bg-gray-200 rounded-full overflow-hidden">
                            <div id="step-line-1" class="h-full bg-[#204d4f] transition-all duration-500 ease-in-out w-0"></div>
                        </div>

                        {{-- Step 2 Indicator --}}
                        <div class="step-indicator flex flex-col items-center shrink-0" data-step="2">
                            <div class="step-bubble w-11 h-11 sm:w-12 sm:h-12 rounded-full flex items-center justify-center bg-white text-gray-400 border-2 border-gray-200 shadow-xs transition-all duration-300">
                                <span class="step-number text-sm font-bold">2</span>
                                <x-lucide-check class="step-check w-5 h-5 hidden" />
                            </div>
                            <span class="step-label mt-2.5 text-xs sm:text-sm font-medium text-gray-400">Order Review</span>
                        </div>

                        {{-- Connecting Line 2 (Between Step 2 & Step 3) with spacing --}}
                        <div class="flex-1 mx-2 sm:mx-3 mt-5.5 sm:mt-6 h-[2px] bg-gray-200 rounded-full overflow-hidden">
                            <div id="step-line-2" class="h-full bg-[#204d4f] transition-all duration-500 ease-in-out w-0"></div>
                        </div>

                        {{-- Step 3 Indicator --}}
                        <div class="step-indicator flex flex-col items-center shrink-0" data-step="3">
                            <div class="step-bubble w-11 h-11 sm:w-12 sm:h-12 rounded-full flex items-center justify-center bg-white text-gray-400 border-2 border-gray-200 shadow-xs transition-all duration-300">
                                <span class="step-number text-sm font-bold">3</span>
                                <x-lucide-check class="step-check w-5 h-5 hidden" />
                            </div>
                            <span class="step-label mt-2.5 text-xs sm:text-sm font-medium text-gray-400">Payment</span>
                        </div>

                        {{-- Connecting Line 3 (Between Step 3 & Step 4) with spacing --}}
                        <div class="flex-1 mx-2 sm:mx-3 mt-5.5 sm:mt-6 h-[2px] bg-gray-200 rounded-full overflow-hidden">
                            <div id="step-line-3" class="h-full bg-[#204d4f] transition-all duration-500 ease-in-out w-0"></div>
                        </div>

                        {{-- Step 4 Indicator --}}
                        <div class="step-indicator flex flex-col items-center shrink-0" data-step="4">
                            <div class="step-bubble w-11 h-11 sm:w-12 sm:h-12 rounded-full flex items-center justify-center bg-white text-gray-400 border-2 border-gray-200 shadow-xs transition-all duration-300">
                                <span class="step-number text-sm font-bold">4</span>
                                <x-lucide-check class="step-check w-5 h-5 hidden" />
                            </div>
                            <span class="step-label mt-2.5 text-xs sm:text-sm font-medium text-gray-400">Confirmation</span>
                        </div>

                    </div>
                </div>
            </div>



            {{-- STEP 1: DELIVERY DETAILS --}}
            <section id="step-1" class="step-section {{ $confirmedOrder ? 'hidden' : 'block' }}">
                <div class="w-full max-w-5xl mx-auto bg-white rounded-3xl border border-gray-100 p-5 sm:p-8 lg:p-10 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-6 border-b border-gray-100 mb-6">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#204d4f]/10 text-[#204d4f] flex items-center justify-center">
                                <x-lucide-map-pin class="w-5 h-5" />
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-gray-900">Step 1: Delivery Details</h2>
                                <p class="text-xs text-gray-500">Please provide your complete delivery information</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-start sm:self-auto">
                            <span class="inline-flex items-center gap-1.5 text-xs text-emerald-700 bg-emerald-50 border border-emerald-200/80 px-3 py-1.5 rounded-full font-medium shadow-2xs">
                                <x-lucide-check-circle-2 class="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                                <span>Defaulted from user profile</span>
                            </span>
                            <button type="button"
                                    onclick="resetToProfileDetails()"
                                    title="Restore default profile details"
                                    class="inline-flex items-center gap-1 text-xs text-[#204d4f] hover:text-[#d09523] font-semibold px-2.5 py-1.5 rounded-lg hover:bg-gray-50 transition cursor-pointer">
                                <x-lucide-rotate-ccw class="w-3.5 h-3.5" />
                                <span class="hidden sm:inline">Reset Defaults</span>
                            </button>
                        </div>
                    </div>

                    <form id="delivery-form" class="space-y-5" onsubmit="event.preventDefault(); goToStep(2);">
                        {{-- Name & Email --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    Full Name <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="text"
                                           id="shipping_name"
                                           name="shipping_name"
                                           required
                                           value="{{ $defaultName }}"
                                           placeholder="e.g. John Doe"
                                           class="w-full pl-10 pr-4 py-3 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition">
                                    <x-lucide-user class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    Email Address <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="email"
                                           id="shipping_email"
                                           name="shipping_email"
                                           required
                                           value="{{ $defaultEmail }}"
                                           placeholder="e.g. john@example.com"
                                           class="w-full pl-10 pr-4 py-3 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition">
                                    <x-lucide-mail class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                                </div>
                            </div>
                        </div>

                        {{-- Mobile Number --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Mobile Number <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-500">+91</span>
                                <input type="tel"
                                       id="shipping_phone"
                                       name="shipping_phone"
                                       required
                                       pattern="[0-9]{10}"
                                       value="{{ $defaultPhone }}"
                                       placeholder="10-digit mobile number"
                                       class="w-full pl-12 pr-4 py-3 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition">
                            </div>
                            <p class="text-[11px] text-gray-400 mt-1">We will send delivery updates and OTP on this number.</p>
                        </div>

                        {{-- Complete Address --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Complete Address (House / Flat No, Street, Landmark) <span class="text-rose-500">*</span>
                            </label>
                            <textarea id="shipping_address"
                                      name="shipping_address"
                                      rows="2"
                                      required
                                      placeholder="e.g. Flat 402, Green Valley Apartments, MG Road"
                                      class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition">{{ $defaultAddress }}</textarea>
                        </div>

                        {{-- State, City, Pincode --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    State <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       id="shipping_state"
                                       name="shipping_state"
                                       required
                                       value="{{ $defaultState }}"
                                       placeholder="e.g. Maharashtra"
                                       class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    City <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       id="shipping_city"
                                       name="shipping_city"
                                       required
                                       value="{{ $defaultCity }}"
                                       placeholder="e.g. Mumbai"
                                       class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    Pincode <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       id="shipping_postal_code"
                                       name="shipping_postal_code"
                                       required
                                       pattern="[0-9]{6}"
                                       value="{{ $defaultPincode }}"
                                       placeholder="6-digit PIN"
                                       class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition">
                            </div>
                        </div>

                        {{-- Delivery Instructions (Optional) --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Delivery Instructions (Optional)
                            </label>
                            <input type="text"
                                   id="notes"
                                   name="notes"
                                   placeholder="e.g. Please leave package with security guard or call upon arrival"
                                   class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:border-[#204d4f] focus:ring-1 focus:ring-[#204d4f] outline-none transition">
                        </div>

                        {{-- Action Button --}}
                        <div class="pt-6 border-t border-gray-100 flex items-center justify-between">
                            <a href="{{ route('cart') }}" class="text-xs font-semibold text-gray-500 hover:text-gray-800 flex items-center gap-1.5">
                                <x-lucide-arrow-left class="w-4 h-4" />
                                <span>Back to Cart</span>
                            </a>

                            <button type="submit"
                                    class="py-3.5 px-8 bg-[#204d4f] hover:bg-[#1a3f41] text-white font-bold text-sm rounded-xl shadow-md transition flex items-center gap-2 cursor-pointer">
                                <span>Continue to Order Review</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            {{-- STEP 2: ORDER REVIEW --}}
            <section id="step-2" class="step-section hidden">
                <div class="w-full max-w-6xl mx-auto space-y-6">
                    <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-8 shadow-sm">
                        <div class="flex items-center justify-between pb-5 border-b border-gray-100 mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#204d4f]/10 text-[#204d4f] flex items-center justify-center">
                                    <x-lucide-clipboard-list class="w-5 h-5" />
                                </div>
                                <div>
                                    <h2 class="text-xl font-bold text-gray-900">Step 2: Order Review</h2>
                                    <p class="text-xs text-gray-500">Please review your items, price breakdown, and delivery address</p>
                                </div>
                            </div>
                            <button type="button" onclick="goToStep(1)" class="text-xs font-semibold text-[#204d4f] hover:underline flex items-center gap-1 cursor-pointer">
                                <span>Edit Address</span>
                            </button>
                        </div>

                        {{-- Delivery Summary Banner --}}
                        <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100 mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-sm">
                            <div class="flex items-start gap-3">
                                <x-lucide-map-pin class="w-5 h-5 text-[#204d4f] shrink-0 mt-0.5" />
                                <div>
                                    <p class="font-bold text-gray-900">
                                        Deliver to: <span id="review-name" class="font-semibold text-gray-800"></span> (<span id="review-phone" class="text-gray-600"></span>)
                                    </p>
                                    <p id="review-address-full" class="text-xs text-gray-600 mt-0.5"></p>
                                    <p id="review-notes-container" class="text-xs text-gray-500 italic mt-1 hidden">
                                        Note: <span id="review-notes"></span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Products List --}}
                        <div class="space-y-4 mb-6">
                            <h3 class="text-sm font-bold uppercase tracking-wider text-gray-400">Products in this Order</h3>
                            <div class="divide-y divide-gray-100 border border-gray-100 rounded-2xl overflow-hidden">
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
                                    @endphp
                                    <div class="p-4 flex items-center justify-between gap-4 bg-white hover:bg-gray-50/50 transition">
                                        <div class="flex items-center gap-4 min-w-0">
                                            <div class="w-16 h-16 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center p-1.5 shrink-0 overflow-hidden">
                                                <img src="{{ asset('images/placeholder.png') }}"
                                                     data-s3-key="{{ $imageKey }}"
                                                     data-s3-auto="true"
                                                     alt="{{ $product->name }}"
                                                     class="s3-img max-h-full max-w-full object-contain"
                                                     onerror="this.src='{{ asset('images/placeholder.png') }}'" />
                                            </div>
                                            <div class="min-w-0">
                                                <h4 class="text-sm font-semibold text-gray-900 truncate" title="{{ $product->name }}">
                                                    {{ $product->name }}
                                                </h4>
                                                <p class="text-xs text-gray-500 mt-0.5">
                                                    Qty: <span class="font-bold text-gray-800">{{ $item->quantity }}</span> &times; ₹{{ number_format($unitPrice, 2) }}
                                                    @if ($hasDiscount)
                                                        <span class="text-[11px] text-gray-400 line-through ml-1">₹{{ number_format((float) $product->price, 2) }}</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <p class="text-sm font-bold text-gray-900">₹{{ number_format($lineTotal, 2) }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Price Breakdown --}}
                        <div class="bg-gray-50/80 rounded-2xl p-5 border border-gray-100 space-y-2.5 text-sm">
                            <div class="flex justify-between text-gray-600">
                                <span>Items Subtotal ({{ $itemsCount }} items)</span>
                                <span class="font-medium text-gray-900">₹{{ number_format($subtotal, 2) }}</span>
                            </div>
                            @if ($totalSavings > 0)
                                <div class="flex justify-between text-emerald-600">
                                    <span>Applied Discounts</span>
                                    <span class="font-semibold">-₹{{ number_format($totalSavings, 2) }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between text-gray-600">
                                <span>Shipping Charges</span>
                                <span class="font-semibold text-emerald-600">FREE</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>Tax / GST</span>
                                <span class="text-xs text-gray-400">Included in MRP</span>
                            </div>
                            <div class="pt-3 border-t border-gray-200/80 flex items-baseline justify-between text-base">
                                <span class="font-bold text-gray-900">Final Order Total</span>
                                <span class="text-2xl font-black text-[#204d4f]">₹{{ number_format($finalTotal, 2) }}</span>
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="pt-6 border-t border-gray-100 flex items-center justify-between">
                            <button type="button"
                                    onclick="goToStep(1)"
                                    class="text-xs font-semibold text-gray-500 hover:text-gray-800 flex items-center gap-1.5 cursor-pointer">
                                <x-lucide-arrow-left class="w-4 h-4" />
                                <span>Back to Delivery Details</span>
                            </button>

                            <button type="button"
                                    onclick="proceedToPayment()"
                                    class="py-3.5 px-8 bg-[#204d4f] hover:bg-[#1a3f41] text-white font-bold text-sm rounded-xl shadow-md transition flex items-center gap-2 cursor-pointer">
                                <span>Proceed to Payment</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- STEP 3: PAYMENT (DIRECT RAZORPAY) --}}
            <section id="step-3" class="step-section hidden">
                <div class="w-full max-w-4xl mx-auto">
                    <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-10 shadow-sm">
                        <div class="flex items-center gap-3 pb-6 border-b border-gray-100 mb-6">
                            <div class="w-10 h-10 rounded-xl bg-[#204d4f]/10 text-[#204d4f] flex items-center justify-center">
                                <x-lucide-shield-check class="w-5 h-5 text-[#204d4f]" />
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-gray-900">Step 3: Razorpay Payment</h2>
                                <p class="text-xs text-gray-500">Fast, 256-bit SSL encrypted online payment gateway</p>
                            </div>
                        </div>

                        {{-- Total Payable Banner --}}
                        <div class="bg-emerald-50/60 border border-emerald-100 rounded-2xl p-5 mb-6 flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold text-emerald-800 uppercase tracking-wider">Total Amount to Pay</p>
                                <p class="text-xs text-gray-500 mt-0.5">Includes all taxes and free delivery</p>
                            </div>
                            <div class="text-right">
                                <span class="text-2xl font-black text-[#204d4f]">₹{{ number_format($finalTotal, 2) }}</span>
                            </div>
                        </div>

                        {{-- Razorpay Showcase Card --}}
                        <div class="rounded-2xl border-2 border-[#204d4f]/30 bg-gradient-to-br from-[#204d4f]/5 via-white to-gray-50 p-6 mb-6">
                            <div class="flex items-center justify-between pb-4 border-b border-gray-200/60 mb-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-[#204d4f] text-white flex items-center justify-center font-bold text-xs">
                                        R
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">Razorpay Secure Checkout</p>
                                        <p class="text-[11px] text-gray-500">Direct instant gateway integration</p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-100/80 px-2.5 py-1 rounded-full">
                                    <x-lucide-lock class="w-3.5 h-3.5" />
                                    <span>256-Bit SSL</span>
                                </span>
                            </div>

                            <p class="text-xs text-gray-600 mb-4">
                                Securely pay with Razorpay using UPI, Cards, NetBanking, or Wallets:
                            </p>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                <div class="p-2.5 bg-white rounded-xl border border-gray-200 text-center font-medium text-gray-700 shadow-2xs">
                                    <p class="font-bold text-[#204d4f]">UPI</p>
                                    <p class="text-[10px] text-gray-400">GPay, PhonePe, Paytm</p>
                                </div>
                                <div class="p-2.5 bg-white rounded-xl border border-gray-200 text-center font-medium text-gray-700 shadow-2xs">
                                    <p class="font-bold text-[#204d4f]">Cards</p>
                                    <p class="text-[10px] text-gray-400">Debit / Credit</p>
                                </div>
                                <div class="p-2.5 bg-white rounded-xl border border-gray-200 text-center font-medium text-gray-700 shadow-2xs">
                                    <p class="font-bold text-[#204d4f]">Net Banking</p>
                                    <p class="text-[10px] text-gray-400">50+ Banks</p>
                                </div>
                                <div class="p-2.5 bg-white rounded-xl border border-gray-200 text-center font-medium text-gray-700 shadow-2xs">
                                    <p class="font-bold text-[#204d4f]">Wallets</p>
                                    <p class="text-[10px] text-gray-400">Paytm, Mobikwik</p>
                                </div>
                            </div>
                        </div>

                        {{-- Connecting / Loading Notification --}}
                        <div id="rzp-loading-indicator" class="hidden my-4 p-4 rounded-xl bg-[#204d4f]/5 border border-[#204d4f]/20 text-[#204d4f] flex items-center justify-center gap-3 text-sm font-semibold">
                            <svg class="animate-spin w-5 h-5 text-[#204d4f]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Loading Razorpay Checkout Gateway...</span>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="space-y-3">
                            <button type="button"
                                    id="btn-pay-now"
                                    onclick="processRazorpayPayment()"
                                    class="w-full py-4 px-6 bg-[#204d4f] hover:bg-[#1a3f41] text-white font-bold text-sm sm:text-base rounded-xl shadow-lg transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer focus:outline-none">
                                <x-lucide-shield-check class="w-5 h-5 text-[#f4b942]" />
                                <span id="btn-pay-now-text">Pay ₹{{ number_format($finalTotal, 2) }} via Razorpay</span>
                            </button>

                            <button type="button"
                                    onclick="goToStep(2)"
                                    class="w-full py-2.5 text-xs font-semibold text-gray-500 hover:text-gray-800 text-center transition cursor-pointer">
                                Back to Order Review
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- STEP 4: ORDER CONFIRMATION --}}
            <section id="step-4" class="step-section {{ $confirmedOrder ? 'block' : 'hidden' }}">
                <div class="w-full max-w-5xl mx-auto">
                    <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-10 shadow-sm text-center">
                        {{-- Celebration Icon --}}
                        <div class="w-20 h-20 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 shadow-inner animate-in zoom-in duration-300">
                            <x-lucide-check-circle class="w-10 h-10" />
                        </div>

                        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900">Order Confirmed!</h2>
                        <p class="text-sm text-gray-500 mt-1 max-w-md mx-auto">
                            Thank you for shopping with SwiftCart! We've received your order and will start packing it right away.
                        </p>

                        {{-- Quick Order Reference Banner --}}
                        <div class="mt-6 p-4 rounded-2xl bg-gray-50 border border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-left">
                            <div>
                                <p class="text-xs text-gray-400 font-semibold uppercase tracking-wider">Order Reference ID</p>
                                <p id="confirmed-order-number" class="text-base font-bold text-[#204d4f] select-all">
                                    {{ $confirmedOrder?->order_number ?? 'ORD-PENDING' }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <span id="confirmed-payment-status" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    {{ $confirmedOrder ? ucfirst($confirmedOrder->payment_status) : 'Confirmed' }}
                                </span>

                                <button type="button"
                                        onclick="copyOrderNumber()"
                                        class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-100 transition flex items-center gap-1 cursor-pointer"
                                        title="Copy Order ID">
                                    <x-lucide-copy class="w-3.5 h-3.5" />
                                    <span id="copy-text">Copy</span>
                                </button>
                            </div>
                        </div>

                        {{-- Details Breakdown Card --}}
                        <div class="mt-6 text-left border border-gray-100 rounded-2xl p-5 sm:p-6 space-y-5">
                            {{-- Info Grid --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-5 border-b border-gray-100 text-sm">
                                <div>
                                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Order Date</p>
                                    <div class="flex items-center gap-2 text-gray-800 font-medium">
                                        <x-lucide-calendar class="w-4 h-4 text-[#204d4f]" />
                                        <span id="confirmed-order-date">
                                            {{ $confirmedOrder ? $confirmedOrder->created_at->format('M d, Y, h:i A') : now()->format('M d, Y, h:i A') }}
                                        </span>
                                    </div>
                                </div>

                                <div>
                                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Estimated Delivery</p>
                                    <div class="flex items-center gap-2 text-emerald-700 font-semibold">
                                        <x-lucide-truck class="w-4 h-4 text-emerald-600" />
                                        <span id="confirmed-estimated-delivery">
                                            {{ now()->addDays(3)->format('M d') }} - {{ now()->addDays(5)->format('M d, Y') }} (3-5 days)
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- Delivery Address Summary --}}
                            <div class="pb-5 border-b border-gray-100 text-sm">
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Delivery Address</p>
                                <div class="bg-gray-50/70 p-3.5 rounded-xl border border-gray-100">
                                    <p class="font-bold text-gray-900" id="confirmed-delivery-name">
                                        {{ $confirmedOrder?->shipping_name ?? '' }}
                                    </p>
                                    <p class="text-xs text-gray-600 mt-0.5" id="confirmed-delivery-phone">
                                        {{ $confirmedOrder ? 'Phone: ' . $confirmedOrder->shipping_phone : '' }}
                                    </p>
                                    <p class="text-xs text-gray-600 mt-0.5" id="confirmed-delivery-address">
                                        @if ($confirmedOrder)
                                            {{ $confirmedOrder->shipping_address }}, {{ $confirmedOrder->shipping_city }}, {{ $confirmedOrder->shipping_state }} - {{ $confirmedOrder->shipping_postal_code }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            {{-- Order Items Summary --}}
                            <div class="space-y-3">
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Order Items Summary</p>
                                <div id="confirmed-items-list" class="divide-y divide-gray-100">
                                    @if ($confirmedOrder)
                                        @foreach ($confirmedOrder->items as $it)
                                            <div class="py-2.5 flex items-center justify-between text-sm">
                                                <div class="min-w-0 pr-4">
                                                    <p class="font-semibold text-gray-900 truncate">{{ $it->product_name }}</p>
                                                    <p class="text-xs text-gray-400">Qty: {{ $it->quantity }} &times; ₹{{ number_format((float) $it->price, 2) }}</p>
                                                </div>
                                                <span class="font-bold text-gray-900 shrink-0">₹{{ number_format((float) $it->total_price, 2) }}</span>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>

                                {{-- Final Amount --}}
                                <div class="pt-3 border-t border-gray-200 flex items-baseline justify-between text-base">
                                    <span class="font-bold text-gray-900">Total Paid</span>
                                    <span class="text-xl font-black text-[#204d4f]" id="confirmed-total-amount">
                                        ₹{{ number_format($finalTotal, 2) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
                            <a href="{{ route('profile') }}"
                               class="w-full sm:w-auto px-8 py-3.5 bg-[#204d4f] hover:bg-[#1a3f41] text-white text-sm font-bold rounded-xl shadow-md transition flex items-center justify-center gap-2">
                                <x-lucide-truck class="w-4 h-4 text-[#f4b942]" />
                                <span>Track Order in My Profile</span>
                            </a>

                            <a href="{{ route('product') }}"
                               class="w-full sm:w-auto px-8 py-3.5 bg-gray-100 hover:bg-gray-200 text-gray-800 text-sm font-semibold rounded-xl transition text-center">
                                Continue Shopping
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endif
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
        {{-- Razorpay Checkout SDK --}}
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>

        <script>
            // State
            let currentStep = {{ $confirmedOrder ? 4 : 1 }};
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const ordersApiUrl = '{{ url('/api/orders') }}';
            const createPaymentUrl = '{{ url('/api/payments/create-order') }}';
            const verifyPaymentUrl = '{{ url('/api/payments/verify') }}';
            const spinnerTpl = document.getElementById('tpl-icon-spinner')?.innerHTML || '';

            // Injected cart items data from server
            const cartItemsData = @json($jsCartItems);

            // Initial delivery details populated from profile defaults
            let deliveryData = {
                shipping_name: @json($defaultName),
                shipping_email: @json($defaultEmail),
                shipping_phone: @json($defaultPhone),
                shipping_address: @json($defaultAddress),
                shipping_city: @json($defaultCity),
                shipping_state: @json($defaultState),
                shipping_postal_code: @json($defaultPincode),
                shipping_country: 'India',
                notes: ''
            };

            const defaultProfile = {
                name: @json($defaultName),
                email: @json($defaultEmail),
                phone: @json($defaultPhone),
                address: @json($defaultAddress),
                city: @json($defaultCity),
                state: @json($defaultState),
                pincode: @json($defaultPincode)
            };

            function resetToProfileDetails() {
                const nameEl = document.getElementById('shipping_name');
                const emailEl = document.getElementById('shipping_email');
                const phoneEl = document.getElementById('shipping_phone');
                const addressEl = document.getElementById('shipping_address');
                const cityEl = document.getElementById('shipping_city');
                const stateEl = document.getElementById('shipping_state');
                const pincodeEl = document.getElementById('shipping_postal_code');

                if (nameEl) nameEl.value = defaultProfile.name || '';
                if (emailEl) emailEl.value = defaultProfile.email || '';
                if (phoneEl) phoneEl.value = defaultProfile.phone || '';
                if (addressEl) addressEl.value = defaultProfile.address || '';
                if (cityEl) cityEl.value = defaultProfile.city || '';
                if (stateEl) stateEl.value = defaultProfile.state || '';
                if (pincodeEl) pincodeEl.value = defaultProfile.pincode || '';

                if (window.showToast) {
                    window.showToast('Profile default details restored', 'info');
                }
            }

            // Pre-populate review fields from defaults on initial load
            if (deliveryData.shipping_name && document.getElementById('review-name')) {
                document.getElementById('review-name').textContent = deliveryData.shipping_name;
            }
            if (deliveryData.shipping_phone && document.getElementById('review-phone')) {
                document.getElementById('review-phone').textContent = '+91 ' + deliveryData.shipping_phone;
            }
            if (deliveryData.shipping_address && document.getElementById('review-address-full')) {
                const initialFullAddr = [
                    deliveryData.shipping_address,
                    deliveryData.shipping_city,
                    deliveryData.shipping_state,
                    deliveryData.shipping_postal_code
                ].filter(Boolean).join(', ');
                document.getElementById('review-address-full').textContent = initialFullAddr;
            }

            // Switch Stepper UI
            function goToStep(step) {
                // Validate before moving from 1 -> 2
                if (step === 2 && currentStep === 1) {
                    const name = document.getElementById('shipping_name')?.value.trim();
                    const email = document.getElementById('shipping_email')?.value.trim();
                    const phone = document.getElementById('shipping_phone')?.value.trim();
                    const address = document.getElementById('shipping_address')?.value.trim();
                    const state = document.getElementById('shipping_state')?.value.trim();
                    const city = document.getElementById('shipping_city')?.value.trim();
                    const pincode = document.getElementById('shipping_postal_code')?.value.trim();
                    const notes = document.getElementById('notes')?.value.trim() || '';

                    if (!name || !email || !phone || !address || !state || !city || !pincode) {
                        window.showToast?.('Please fill in all required delivery details.', 'warning');
                        return;
                    }

                    if (phone.length < 10) {
                        window.showToast?.('Please enter a valid 10-digit mobile number.', 'warning');
                        return;
                    }

                    if (pincode.length < 6) {
                        window.showToast?.('Please enter a valid 6-digit pincode.', 'warning');
                        return;
                    }

                    deliveryData = {
                        shipping_name: name,
                        shipping_email: email,
                        shipping_phone: phone,
                        shipping_address: address,
                        shipping_city: city,
                        shipping_state: state,
                        shipping_postal_code: pincode,
                        shipping_country: 'India',
                        notes: notes
                    };

                    // Populate Step 2 review section
                    document.getElementById('review-name').textContent = name;
                    document.getElementById('review-phone').textContent = '+91 ' + phone;
                    document.getElementById('review-address-full').textContent = `${address}, ${city}, ${state} - ${pincode}`;
                    if (notes) {
                        document.getElementById('review-notes').textContent = notes;
                        document.getElementById('review-notes-container').classList.remove('hidden');
                    } else {
                        document.getElementById('review-notes-container').classList.add('hidden');
                    }
                }

                currentStep = step;

                // Hide all sections, show active
                document.querySelectorAll('.step-section').forEach(sec => sec.classList.add('hidden'));
                const activeSection = document.getElementById(`step-${step}`);
                if (activeSection) {
                    activeSection.classList.remove('hidden');
                    window.scrollTo({ top: 120, behavior: 'smooth' });
                }

                // Update Stepper Line Segments with spacing
                const line1 = document.getElementById('step-line-1');
                const line2 = document.getElementById('step-line-2');
                const line3 = document.getElementById('step-line-3');

                if (line1) line1.style.width = step >= 2 ? '100%' : '0%';
                if (line2) line2.style.width = step >= 3 ? '100%' : '0%';
                if (line3) line3.style.width = step >= 4 ? '100%' : '0%';

                document.querySelectorAll('.step-indicator').forEach(ind => {
                    const indStep = parseInt(ind.dataset.step, 10);
                    const bubble = ind.querySelector('.step-bubble');
                    const label = ind.querySelector('.step-label');
                    const numberSpan = ind.querySelector('.step-number');
                    const checkIcon = ind.querySelector('.step-check');

                    if (indStep < step) {
                        // Completed Step
                        bubble.className = 'step-bubble w-11 h-11 sm:w-12 sm:h-12 rounded-full flex items-center justify-center font-bold text-sm bg-emerald-600 text-white border-2 border-emerald-600 shadow-xs transition-all duration-300';
                        label.className = 'step-label mt-2.5 text-xs sm:text-sm font-semibold text-emerald-700';
                        if (numberSpan) numberSpan.classList.add('hidden');
                        if (checkIcon) checkIcon.classList.remove('hidden');
                    } else if (indStep === step) {
                        // Current Active Step
                        bubble.className = 'step-bubble w-11 h-11 sm:w-12 sm:h-12 rounded-full flex items-center justify-center font-bold text-sm bg-[#204d4f] text-white border-2 border-[#204d4f] ring-4 ring-[#204d4f]/20 shadow-xs transition-all duration-300';
                        label.className = 'step-label mt-2.5 text-xs sm:text-sm font-bold text-[#204d4f]';
                        if (numberSpan) numberSpan.classList.remove('hidden');
                        if (checkIcon) checkIcon.classList.add('hidden');
                    } else {
                        // Upcoming Step
                        bubble.className = 'step-bubble w-11 h-11 sm:w-12 sm:h-12 rounded-full flex items-center justify-center font-bold text-sm bg-white text-gray-400 border-2 border-gray-200 shadow-xs transition-all duration-300';
                        label.className = 'step-label mt-2.5 text-xs sm:text-sm font-medium text-gray-400';
                        if (numberSpan) numberSpan.classList.remove('hidden');
                        if (checkIcon) checkIcon.classList.add('hidden');
                    }
                });

                if (step === 4) {
                    document.getElementById('checkout-stepper-container')?.classList.add('hidden');
                }
            }

            // Dynamically ensure Razorpay SDK script is ready
            async function ensureRazorpayLoaded() {
                if (typeof window.Razorpay === 'function') {
                    return true;
                }
                return new Promise((resolve, reject) => {
                    const existing = document.querySelector('script[src*="checkout.razorpay.com"]');
                    if (existing && typeof window.Razorpay === 'function') {
                        return resolve(true);
                    }
                    const script = document.createElement('script');
                    script.src = 'https://checkout.razorpay.com/v1/checkout.js';
                    script.onload = () => resolve(true);
                    script.onerror = () => reject(new Error('Failed to load Razorpay SDK. Please check your internet connection.'));
                    document.head.appendChild(script);
                });
            }

            let activeOrder = null;
            let isProcessingPayment = false;

            // Direct Razorpay Payment trigger from Step 2
            async function proceedToPayment() {
                goToStep(3);
                await processRazorpayPayment();
            }

            // Direct Razorpay Payment execution
            async function processRazorpayPayment() {
                if (isProcessingPayment) return;

                const payBtn = document.getElementById('btn-pay-now');
                const loadingIndicator = document.getElementById('rzp-loading-indicator');
                const originalBtnContent = payBtn ? payBtn.innerHTML : '';

                if (payBtn) {
                    payBtn.disabled = true;
                    payBtn.classList.add('opacity-80', 'cursor-not-allowed');
                    payBtn.innerHTML = `${spinnerTpl} <span>Connecting to Razorpay...</span>`;
                }
                if (loadingIndicator) {
                    loadingIndicator.classList.remove('hidden');
                }
                isProcessingPayment = true;

                try {
                    await ensureRazorpayLoaded();

                    // 1. Create order on backend if not already created
                    if (!activeOrder) {
                        const orderItemsPayload = cartItemsData.map(item => ({
                            product_id: item.product_id,
                            product_name: item.name,
                            quantity: item.quantity,
                            price: item.price,
                            total_price: parseFloat((item.price * item.quantity).toFixed(2))
                        }));

                        const orderPayload = {
                            shipping_name: deliveryData.shipping_name,
                            shipping_phone: deliveryData.shipping_phone,
                            shipping_address: deliveryData.shipping_address,
                            shipping_city: deliveryData.shipping_city,
                            shipping_state: deliveryData.shipping_state,
                            shipping_postal_code: deliveryData.shipping_postal_code,
                            shipping_country: deliveryData.shipping_country || 'India',
                            payment_method: 'Razorpay',
                            notes: deliveryData.notes || null,
                            discount: 0,
                            shipping_cost: 0,
                            tax: 0,
                            items: orderItemsPayload
                        };

                        const orderRes = await fetch(ordersApiUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify(orderPayload)
                        });

                        const orderData = await orderRes.json();

                        if (!orderRes.ok || !orderData.success) {
                            throw new Error(orderData.message || 'Failed to create order');
                        }

                        activeOrder = orderData.data;

                        // Update navbar badge
                        if (typeof window.updateNavbarCartBadge === 'function') {
                            window.updateNavbarCartBadge(0);
                        }
                        window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: 0 } }));
                    }

                    // 2. Create Razorpay Payment Order
                    const rzpOrderRes = await fetch(createPaymentUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ order_id: activeOrder.id })
                    });

                    const rzpData = await rzpOrderRes.json();

                    if (!rzpOrderRes.ok || !rzpData.success) {
                        renderConfirmationScreen(activeOrder, 'Payment Pending');
                        goToStep(4);
                        window.showToast?.('Order recorded successfully. Complete payment from your orders.', 'info');
                        return;
                    }

                    const rzpInfo = rzpData.data;

                    // 3. Open Razorpay Checkout Modal Directly
                    const options = {
                        key: rzpInfo.key,
                        amount: rzpInfo.amount,
                        currency: rzpInfo.currency || 'INR',
                        name: 'SwiftCart',
                        description: `Order ${activeOrder.order_number}`,
                        image: '{{ asset('images/logo.png') }}',
                        order_id: rzpInfo.razorpay_order_id,
                        prefill: {
                            name: deliveryData.shipping_name,
                            email: deliveryData.shipping_email,
                            contact: deliveryData.shipping_phone
                        },
                        theme: {
                            color: '#204d4f'
                        },
                        handler: async function (response) {
                            if (payBtn) {
                                payBtn.innerHTML = `${spinnerTpl} <span>Verifying Payment...</span>`;
                            }
                            try {
                                const verifyRes = await fetch(verifyPaymentUrl, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': csrfToken,
                                        'X-Requested-With': 'XMLHttpRequest'
                                    },
                                    body: JSON.stringify({
                                        razorpay_order_id: response.razorpay_order_id,
                                        razorpay_payment_id: response.razorpay_payment_id,
                                        razorpay_signature: response.razorpay_signature
                                    })
                                });

                                const verifyData = await verifyRes.json();
                                const confirmed = (verifyRes.ok && verifyData.success)
                                    ? (verifyData.data?.order || activeOrder)
                                    : activeOrder;

                                renderConfirmationScreen(confirmed, 'Paid via Razorpay', response.razorpay_payment_id);
                                goToStep(4);
                                window.showToast?.('Payment verified! Order confirmed.', 'success');
                            } catch (e) {
                                renderConfirmationScreen(activeOrder, 'Payment Captured');
                                goToStep(4);
                            } finally {
                                isProcessingPayment = false;
                                activeOrder = null;
                            }
                        },
                        modal: {
                            ondismiss: function () {
                                isProcessingPayment = false;
                                if (payBtn) {
                                    payBtn.disabled = false;
                                    payBtn.classList.remove('opacity-80', 'cursor-not-allowed');
                                    payBtn.innerHTML = originalBtnContent;
                                }
                                if (loadingIndicator) {
                                    loadingIndicator.classList.add('hidden');
                                }
                                window.showToast?.('Razorpay checkout closed. Click "Pay via Razorpay" when ready.', 'warning');
                            }
                        }
                    };

                    const rzp = new Razorpay(options);
                    rzp.on('payment.failed', function (response) {
                        window.showToast?.('Payment failed: ' + response.error.description, 'error');
                        isProcessingPayment = false;
                        if (payBtn) {
                            payBtn.disabled = false;
                            payBtn.classList.remove('opacity-80', 'cursor-not-allowed');
                            payBtn.innerHTML = originalBtnContent;
                        }
                        if (loadingIndicator) {
                            loadingIndicator.classList.add('hidden');
                        }
                    });

                    // Direct open
                    rzp.open();

                } catch (error) {
                    isProcessingPayment = false;
                    if (payBtn) {
                        payBtn.disabled = false;
                        payBtn.classList.remove('opacity-80', 'cursor-not-allowed');
                        payBtn.innerHTML = originalBtnContent;
                    }
                    if (loadingIndicator) {
                        loadingIndicator.classList.add('hidden');
                    }
                    window.showToast?.(error.message || 'An error occurred while connecting to Razorpay', 'error');
                }
            }

            // Render details into Step 4
            function renderConfirmationScreen(order, paymentStatus, paymentId = null) {
                document.getElementById('confirmed-order-number').textContent = order.order_number || 'ORD-' + order.id;
                document.getElementById('confirmed-payment-status').textContent = paymentStatus;
                
                const now = new Date();
                const dateOptions = { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' };
                document.getElementById('confirmed-order-date').textContent = now.toLocaleDateString('en-US', dateOptions);

                // Estimated delivery (3-5 days ahead)
                const d1 = new Date();
                d1.setDate(d1.getDate() + 3);
                const d2 = new Date();
                d2.setDate(d2.getDate() + 5);
                const estText = `${d1.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })} - ${d2.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })} (3-5 days)`;
                document.getElementById('confirmed-estimated-delivery').textContent = estText;

                document.getElementById('confirmed-delivery-name').textContent = deliveryData.shipping_name || order.shipping_name || '';
                document.getElementById('confirmed-delivery-phone').textContent = 'Phone: ' + (deliveryData.shipping_phone || order.shipping_phone || '');
                document.getElementById('confirmed-delivery-address').textContent = `${deliveryData.shipping_address || order.shipping_address}, ${deliveryData.shipping_city || order.shipping_city}, ${deliveryData.shipping_state || order.shipping_state} - ${deliveryData.shipping_postal_code || order.shipping_postal_code}`;

                // Render items
                const listEl = document.getElementById('confirmed-items-list');
                if (listEl && cartItemsData.length > 0) {
                    listEl.innerHTML = '';
                    cartItemsData.forEach(item => {
                        const lineTot = (item.price * item.quantity).toFixed(2);
                        listEl.innerHTML += `
                            <div class="py-2.5 flex items-center justify-between text-sm">
                                <div class="min-w-0 pr-4">
                                    <p class="font-semibold text-gray-900 truncate">${item.name}</p>
                                    <p class="text-xs text-gray-400">Qty: ${item.quantity} &times; ₹${item.price.toFixed(2)}</p>
                                </div>
                                <span class="font-bold text-gray-900 shrink-0">₹${lineTot}</span>
                            </div>
                        `;
                    });
                }

                if (order.total_amount) {
                    document.getElementById('confirmed-total-amount').textContent = '₹' + new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2 }).format(order.total_amount);
                }
            }

            // Copy Order ID
            function copyOrderNumber() {
                const num = document.getElementById('confirmed-order-number')?.textContent.trim();
                if (!num) return;
                navigator.clipboard.writeText(num).then(() => {
                    const copyText = document.getElementById('copy-text');
                    if (copyText) {
                        copyText.textContent = 'Copied!';
                        setTimeout(() => copyText.textContent = 'Copy', 2000);
                    }
                    window.showToast?.('Order reference copied to clipboard', 'info');
                });
            }
        </script>
    @endpush
@endsection

