<?php

namespace App\Listeners;

use App\Services\CartService;
use Illuminate\Auth\Events\Login;

class MergeCartOnLogin
{
    public function __construct(private CartService $cartService)
    {
    }

    /**
     * هنگام لاگین، سبد میهمان را با سبد کاربر یکی کن
     */
    public function handle(Login $event): void
    {
        $request = $event->request;
        $user = $event->user;

        // سبد میهمان (session-based) را پیدا و merge کن
        $this->cartService->mergeGuestCartOnLogin($request, $user->id);
    }
}
