<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class CartController extends Controller
{
    protected $rules = [
        'product_id' => 'required|exists:products,id',
        'quantity' => 'required|integer|min:1',
    ];

    protected array $messages = [
        'product_id.required' => 'The product_id field is required.',
        'product_id.exists' => 'The selected product_id is invalid.',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            Gate::authorize('viewAny', Cart::class);
            $validation = request()->validate([
                'page' => 'integer|min:1',
                'per_page' => 'integer|min:1|max:100',
            ], [
                'page.integer' => 'The page must be an integer.',
                'page.min' => 'The page must be at least 1.',
                'per_page.integer' => 'The per_page must be an integer.',
                'per_page.min' => 'The per_page must be at least 1.',
                'per_page.max' => 'The per_page may not be greater than 100.',
            ]);

            $userId = auth()->id();
            $page = (int) ($validation['page'] ?? 1);
            $perPage = (int) ($validation['per_page'] ?? 10);

            $cacheKey = "carts:user:{$userId}:page:{$page}:per_page:{$perPage}";

            class_exists(LengthAwarePaginator::class);

            $carts = Cache::tags(["carts:user:{$userId}"])
                ->remember($cacheKey, now()->addMinutes(10), function () use ($userId, $perPage) {
                    return Cart::with('product')
                        ->where('user_id', $userId)
                        ->latest()
                        ->paginate($perPage);
                });

            if ($carts instanceof \__PHP_Incomplete_Class || ! is_object($carts) || ! method_exists($carts, 'isEmpty')) {
                Cache::tags(["carts:user:{$userId}"])->flush();
                $carts = Cart::with('product')
                    ->where('user_id', $userId)
                    ->latest()
                    ->paginate($perPage);
            }

            if ($carts->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No carts found',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Carts fetched successfully',
                'data' => $carts,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            Log::error('Error occurred while fetching carts', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Error occurred while fetching carts',
            ], 500);
        }
    }

    /**
     * Get the total cart item count for the authenticated user.
     */
    public function count(Request $request)
    {
        try {
            $userId = $request->user()->id;
            $count = Cart::where('user_id', $userId)->count();

            return response()->json([
                'success' => true,
                'count' => $count,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'count' => 0,
            ]);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            Gate::authorize('create', Cart::class);
            $validatedData = $request->validate($this->rules, $this->messages);

            $exists = Cart::where('user_id', $request->user()->id)
                ->where('product_id', $request->input('product_id'))
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Item already in cart',
                    'cart_count' => Cart::where('user_id', $request->user()->id)->count(),
                ], 409);
            }

            $validatedData['user_id'] = $request->user()->id;
            $cart = Cart::create($validatedData);
            // No manual Cache::flush() needed — CartObserver::created() handles it

            $cartCount = Cart::where('user_id', $request->user()->id)->count();

            return response()->json([
                'success' => true,
                'message' => 'Item added to cart successfully',
                'data' => $cart,
                'cart_count' => $cartCount,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while adding item to cart',
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Cart $cart)
    {
        try {
            Gate::authorize('update', $cart);
            $validatedData = $request->validate([
                'quantity' => 'required|integer|min:1',
            ], [
                'quantity.required' => 'The quantity field is required.',
                'quantity.integer' => 'The quantity must be an integer.',
                'quantity.min' => 'The quantity must be at least 1.',
            ]);

            $cart->update($validatedData);
            // No manual Cache::flush() needed — CartObserver::updated() handles it
            $cartCount = Cart::where('user_id', $cart->user_id)->count();

            return response()->json([
                'success' => true,
                'message' => 'Cart item updated successfully',
                'data' => $cart->load('product'),
                'cart_count' => $cartCount,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while updating cart item',
            ], 500);
        }
    }

    /**
     * Clear all items in the user's cart.
     */
    public function clear(Request $request)
    {
        try {
            $userId = $request->user()->id;
            Cart::where('user_id', $userId)->delete();
            // CartObserver::deleted() or manual tag flush
            Cache::tags(["carts:user:{$userId}"])->flush();

            return response()->json([
                'success' => true,
                'message' => 'Cart cleared successfully',
                'cart_count' => 0,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while clearing cart',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Cart $cart)
    {
        try {
            Gate::authorize('delete', $cart);
            $userId = $cart->user_id;
            $cart->delete();
            // No manual Cache::flush() needed — CartObserver::deleted() handles it
            $cartCount = Cart::where('user_id', $userId)->count();

            return response()->json([
                'success' => true,
                'message' => 'Cart item removed successfully',
                'cart_count' => $cartCount,
            ]);
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while removing cart item',
            ], 500);
        }
    }
}
