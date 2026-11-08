<?php

namespace App\Http\Controllers;

use App\Models\Wishlist;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class WishlistController extends Controller
{
    private array $rules = [
        'product_id' => 'required|exists:products,id',
    ];

    private array $messages = [
        'product_id.required' => 'The product_id field is required.',
        'product_id.exists' => 'The selected product_id is invalid.',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            Gate::authorize('viewAny', Wishlist::class);

            $validatedData = request()->validate([
                'page' => 'nullable|integer|min:1',
                'per_page' => 'nullable|integer|min:1|max:100',
            ], [
                'page.integer' => 'The page must be an integer.',
                'page.min' => 'The page must be at least 1.',
                'per_page.integer' => 'The per_page must be an integer.',
                'per_page.min' => 'The per_page must be at least 1.',
                'per_page.max' => 'The per_page may not be greater than 100.',
            ]);

            $userId = auth()->id();
            $page = (int) ($validatedData['page'] ?? 1);
            $perPage = (int) ($validatedData['per_page'] ?? 10);

            $cacheKey = "wishlists:user:{$userId}:page:{$page}:per_page:{$perPage}";

            class_exists(LengthAwarePaginator::class);

            $wishlists = Cache::tags(["wishlists:user:{$userId}"])
                ->remember($cacheKey, now()->addMinutes(10), function () use ($userId, $perPage) {
                    return Wishlist::with('product')
                        ->where('user_id', $userId)
                        ->latest()
                        ->paginate($perPage);
                });

            if ($wishlists instanceof \__PHP_Incomplete_Class || ! is_object($wishlists) || ! method_exists($wishlists, 'isEmpty')) {
                Cache::tags(["wishlists:user:{$userId}"])->flush();
                $wishlists = Wishlist::with('product')
                    ->where('user_id', $userId)
                    ->latest()
                    ->paginate($perPage);
            }

            if ($wishlists->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No wishlists found',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Wishlists fetched successfully',
                'data' => $wishlists,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to view wishlists',
            ], 403);
        } catch (Throwable $e) {
            Log::error('Error occurred while fetching wishlists', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Error occurred while fetching wishlists',
            ], 500);
        }
    }

    /**
     * Get the total wishlist item count for the authenticated user.
     */
    public function count(Request $request)
    {
        try {
            $userId = $request->user()->id;
            $count = Wishlist::where('user_id', $userId)->count();

            return response()->json([
                'success' => true,
                'count' => $count,
            ]);
        } catch (\Exception $e) {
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
            Gate::authorize('create', Wishlist::class);

            $validatedData = $request->validate($this->rules, $this->messages);
            $validatedData['user_id'] = Auth::id();
            $validatedData['product_id'] = $request->input('product_id');
            $exists = Wishlist::where('user_id', $request->user()->id)
                ->where('product_id', $validatedData['product_id'])
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Item already in wishlist',
                    'wishlist_count' => Wishlist::where('user_id', $request->user()->id)->count(),
                ], 409);
            }
            $wishlist = Wishlist::create($validatedData);
            $wishlistCount = Wishlist::where('user_id', $request->user()->id)->count();

            return response()->json([
                'success' => true,
                'message' => 'Item added to wishlist successfully',
                'data' => $wishlist,
                'wishlist_count' => $wishlistCount,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to create wishlist',
            ], 403);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while creating wishlist',
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Wishlist $wishlist)
    {
        try {
            Gate::authorize('view', $wishlist);

            return response()->json([
                'success' => true,
                'message' => 'Wishlist fetched successfully',
                'data' => $wishlist->load('product'),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to view this wishlist',
            ], 403);
        }
    }

    /**
     * Toggle an item in the user's wishlist (add if missing, remove if present).
     */
    public function toggle(Request $request)
    {
        try {
            Gate::authorize('create', Wishlist::class);
            $validatedData = $request->validate($this->rules, $this->messages);
            $userId = $request->user()->id;
            $productId = $validatedData['product_id'];

            $wishlist = Wishlist::where('user_id', $userId)
                ->where('product_id', $productId)
                ->first();

            if ($wishlist) {
                Gate::authorize('delete', $wishlist);
                $wishlist->delete();
                $wishlistCount = Wishlist::where('user_id', $userId)->count();

                return response()->json([
                    'success' => true,
                    'action' => 'removed',
                    'is_wishlisted' => false,
                    'message' => 'Item removed from wishlist',
                    'wishlist_count' => $wishlistCount,
                ]);
            }

            $wishlist = Wishlist::create([
                'user_id' => $userId,
                'product_id' => $productId,
            ]);
            $wishlistCount = Wishlist::where('user_id', $userId)->count();

            return response()->json([
                'success' => true,
                'action' => 'added',
                'is_wishlisted' => true,
                'message' => 'Item added to wishlist successfully',
                'data' => $wishlist,
                'wishlist_count' => $wishlistCount,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to update wishlist',
            ], 403);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while updating wishlist',
            ], 500);
        }
    }

    /**
     * Remove an item from the wishlist by its product ID.
     */
    public function destroyByProduct(Request $request, int|string $productId)
    {
        try {
            $userId = $request->user()->id;
            $wishlist = Wishlist::where('user_id', $userId)
                ->where('product_id', $productId)
                ->first();

            if (! $wishlist) {
                return response()->json([
                    'success' => false,
                    'message' => 'Item not found in wishlist',
                    'wishlist_count' => Wishlist::where('user_id', $userId)->count(),
                ], 404);
            }

            Gate::authorize('delete', $wishlist);
            $wishlist->delete();
            $wishlistCount = Wishlist::where('user_id', $userId)->count();

            return response()->json([
                'success' => true,
                'action' => 'removed',
                'is_wishlisted' => false,
                'message' => 'Item removed from wishlist successfully',
                'wishlist_count' => $wishlistCount,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to delete this wishlist item',
            ], 403);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while deleting wishlist',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Wishlist $wishlist, Request $request)
    {
        try {
            Gate::authorize('delete', $wishlist);

            $wishlist->delete();
            $wishlistCount = Wishlist::where('user_id', $request->user()->id)->count();

            return response()->json([
                'success' => true,
                'message' => 'Item removed from wishlist successfully',
                'wishlist_count' => $wishlistCount,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to delete this wishlist item',
            ], 403);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error occurred while deleting wishlist',
            ], 500);
        }
    }
}
