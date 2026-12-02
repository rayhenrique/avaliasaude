<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\ApprovalStatus;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ApprovalStatusController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        return match ($user->approval_status) {
            ApprovalStatus::Pending => view('auth.pending'),
            ApprovalStatus::Rejected => view('auth.rejected', ['reason' => $user->rejection_reason]),
            ApprovalStatus::Approved => redirect()->route('dashboard'),
        };
    }
}
