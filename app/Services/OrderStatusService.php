<?php

namespace App\Services;

use App\Mail\RenderedEmail;
use App\Models\CancellationRequest;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderStatusService
{
    public const ALL_STATUSES = [
        'pending_payment' => 'Pending Payment',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'in_transit' => 'In Transit',
        'out_for_delivery' => 'Out for Delivery',
        'delivered' => 'Delivered',
        'cancellation_requested' => 'Cancellation Requested',
        'cancelled' => 'Cancelled',
        'return_requested' => 'Return Requested',
        'returned' => 'Returned',
        'refund_pending' => 'Refund Pending',
        'refunded' => 'Refunded',
    ];

    public function __construct(private ?EmailTemplateRenderer $emailTemplates = null)
    {
        $this->emailTemplates = $emailTemplates ?? app(EmailTemplateRenderer::class);
    }

    /** @return array<string, string> */
    public function availableTransitions(Order $order): array
    {
        return match ($order->status) {
            'pending_payment' => ($order->payment_status === 'paid' ? ['confirmed' => 'Confirm paid order'] : []) + [
                'cancellation_requested' => 'Record cancellation request',
                'cancelled' => 'Cancel order',
            ],
            'cancellation_requested' => [
                'cancelled' => 'Approve cancellation',
                'confirmed' => 'Reject cancellation (return to confirmed)',
                'processing' => 'Reject cancellation (return to processing)',
                'pending_payment' => 'Reject cancellation (return to pending payment)',
            ],
            'confirmed' => [
                'processing' => 'Mark processing',
                'cancellation_requested' => 'Record cancellation request',
            ] + ($order->payment_status === 'paid' ? [] : ['cancelled' => 'Cancel order']),
            'processing' => [
                'shipped' => 'Mark shipped',
                'cancellation_requested' => 'Record cancellation request',
            ] + ($order->payment_status === 'paid' ? [] : ['cancelled' => 'Cancel order']),
            'shipped' => [
                'in_transit' => 'Mark in transit',
                'out_for_delivery' => 'Mark out for delivery',
                'delivered' => 'Mark delivered',
            ],
            'in_transit' => [
                'out_for_delivery' => 'Mark out for delivery',
                'delivered' => 'Mark delivered',
            ],
            'out_for_delivery' => [
                'delivered' => 'Mark delivered',
            ],
            'delivered' => ['return_requested' => 'Record return request'],
            'return_requested' => [
                'returned' => 'Approve return',
                'delivered' => 'Reject return (remain delivered)',
            ],
            'returned' => ['refund_pending' => 'Start refund review'],
            'refund_pending' => ['refunded' => 'Mark refund completed'],
            default => [],
        };
    }

    /** @return array<string, string> */
    public function adminAvailableTransitions(Order $order): array
    {
        return [
            'confirmed' => 'Order Placed',
            'shipped' => 'Shipped',
        'in_transit' => 'In Transit',
        'out_for_delivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            'returned' => 'Returned',
        ];
    }

    public function requestCancellation(Order $order, int $customerId, ?string $note = null): void
    {
        if ($order->user_id !== $customerId) {
            throw ValidationException::withMessages(['order' => 'This order does not belong to you.']);
        }

        if (in_array($order->status, ['shipped', 'delivered', 'cancelled', 'returned'], true)) {
            throw ValidationException::withMessages(['order' => 'Orders that have already shipped, been delivered, or previously cancelled cannot be cancelled.']);
        }

        $this->transition($order, 'cancellation_requested', $note ?: 'Customer requested cancellation.', $customerId);
    }

    public function approveCancellation(CancellationRequest $request, int $actorId, ?string $adminNote = null): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'This cancellation request has already been processed.']);
        }

        DB::transaction(function () use ($request, $actorId, $adminNote): void {
            $order = $request->order;
            $note = 'Cancellation approved by admin: '.($adminNote ?: $request->reason);

            $this->transition($order, 'cancelled', $note, $actorId);

            $comments = $request->comments;
            if ($adminNote) {
                $comments = trim(($comments ? $comments."\nAdmin note: " : 'Admin note: ').$adminNote);
            }

            $request->update([
                'status' => 'approved',
                'comments' => $comments,
            ]);
        });
    }

    public function rejectCancellation(CancellationRequest $request, int $actorId, string $rejectionReason): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'This cancellation request has already been processed.']);
        }

        DB::transaction(function () use ($request, $actorId, $rejectionReason): void {
            $order = $request->order;

            // Determine previous status before cancellation_requested, fallback to confirmed or pending_payment
            $priorHistory = OrderStatusHistory::query()
                ->where('order_id', $order->id)
                ->where('to_status', 'cancellation_requested')
                ->latest()
                ->first();

            $revertStatus = $priorHistory?->from_status ?? ($order->payment_status === 'paid' ? 'confirmed' : 'pending_payment');
            $allowed = $this->availableTransitions($order);

            if (! array_key_exists($revertStatus, $allowed)) {
                $revertStatus = array_key_first(array_filter($allowed, fn ($k) => $k !== 'cancelled', ARRAY_FILTER_USE_KEY)) ?? 'confirmed';
            }

            $note = 'Cancellation rejected by admin: '.$rejectionReason;
            $this->transition($order, $revertStatus, $note, $actorId);

            $comments = trim(($request->comments ? $request->comments."\nRejection reason: " : 'Rejection reason: ').$rejectionReason);
            $request->update([
                'status' => 'rejected',
                'comments' => $comments,
            ]);
        });
    }

    public function approveReturn(ReturnRequest $request, int $actorId, ?string $adminNote = null): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'This return request has already been processed.']);
        }

        DB::transaction(function () use ($request, $actorId, $adminNote): void {
            $order = $request->order;
            $note = 'Return request approved by admin: '.($adminNote ?: $request->reason);

            $this->transition($order, 'returned', $note, $actorId);

            $comments = $request->comments;
            if ($adminNote) {
                $comments = trim(($comments ? $comments."\nAdmin note: " : 'Admin note: ').$adminNote);
            }

            $request->update([
                'status' => 'approved',
                'comments' => $comments,
            ]);
        });
    }

    public function rejectReturn(ReturnRequest $request, int $actorId, string $rejectionReason): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'This return request has already been processed.']);
        }

        DB::transaction(function () use ($request, $actorId, $rejectionReason): void {
            $order = $request->order;
            $note = 'Return rejected by admin: '.$rejectionReason;

            $this->transition($order, 'delivered', $note, $actorId);

            $comments = trim(($request->comments ? $request->comments."\nRejection reason: " : 'Rejection reason: ').$rejectionReason);
            $request->update([
                'status' => 'rejected',
                'comments' => $comments,
            ]);
        });
    }

    public function transition(Order $order, string $toStatus, ?string $note, ?int $actorId, bool $forceAdmin = false): void
    {
        DB::transaction(function () use ($order, $toStatus, $note, $actorId, $forceAdmin): void {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            $actor = $actorId ? User::query()->find($actorId) : Auth::user();
            $isAdmin = $forceAdmin || ($actor && ($actor->isAdmin() || in_array($actor->role, ['admin', 'staff'], true)));

            $allowed = $isAdmin ? $this->adminAvailableTransitions($lockedOrder) : $this->availableTransitions($lockedOrder);

            if (! array_key_exists($toStatus, $allowed)) {
                throw ValidationException::withMessages(['status' => 'That order status change is not allowed.']);
            }

            if (! $isAdmin) {
                if ($toStatus === 'confirmed' && $lockedOrder->payment_status !== 'paid') {
                    throw ValidationException::withMessages(['status' => 'An order can be confirmed only after verified payment.']);
                }

                // Direct cancellation of paid order without cancellation request is restricted
                if ($toStatus === 'cancelled' && $lockedOrder->payment_status === 'paid' && $lockedOrder->status !== 'cancellation_requested') {
                    throw ValidationException::withMessages(['status' => 'Paid orders require review through the cancellation request workflow before cancellation.']);
                }

                if ($toStatus === 'refund_pending' && $lockedOrder->payment_status !== 'paid') {
                    throw ValidationException::withMessages(['status' => 'Only paid orders can enter refund review.']);
                }
            }

            $fromStatus = $lockedOrder->status;
            $orderUpdates = ['status' => $toStatus];
            $validActorId = ($actorId !== null && User::query()->whereKey($actorId)->exists()) ? $actorId : ($actor?->id);

            if ($toStatus === 'cancelled' && $lockedOrder->payment_status === 'paid') {
                $orderUpdates['payment_status'] = 'refund_pending';
                $lockedOrder->payments()->where('status', 'paid')->update(['status' => 'refund_pending']);
            } elseif ($toStatus === 'returned' && $lockedOrder->payment_status === 'paid') {
                $orderUpdates['payment_status'] = 'refund_pending';
                $lockedOrder->payments()->where('status', 'paid')->update(['status' => 'refund_pending']);
            } elseif ($toStatus === 'refunded') {
                $orderUpdates['payment_status'] = 'refunded';
                $lockedOrder->payments()->whereIn('status', ['paid', 'refund_pending'])->update(['status' => 'refunded']);
            }

            $lockedOrder->update($orderUpdates);

            $wasRestocked = in_array($fromStatus, ['cancelled', 'returned'], true);
            $isRestocked = in_array($toStatus, ['cancelled', 'returned'], true);

            if (! $wasRestocked && $isRestocked) {
                $reason = $toStatus === 'returned' ? 'returned' : 'order_cancelled';

                foreach ($lockedOrder->items as $item) {
                    if (! $item->product_id) {
                        continue;
                    }

                    $product = Product::query()->lockForUpdate()->find($item->product_id);

                    if (! $product) {
                        continue;
                    }

                    $variant = $item->product_variant_id
                        ? ProductVariant::query()->lockForUpdate()->find($item->product_variant_id)
                        : null;
                    $quantityAfter = (int) ($variant?->stock_quantity ?? $product->stock_quantity) + $item->quantity;

                    if ($variant) {
                        $variant->update(['stock_quantity' => $quantityAfter]);
                    } else {
                        $product->update(['stock_quantity' => $quantityAfter]);
                    }

                    InventoryMovement::query()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'user_id' => $validActorId,
                        'quantity_delta' => $item->quantity,
                        'quantity_after' => $quantityAfter,
                        'reason' => $reason,
                        'reference' => $lockedOrder->number,
                    ]);
                }
            } elseif ($wasRestocked && ! $isRestocked) {
                // Admin restored previously cancelled/returned order back to active state: re-deduct items from stock
                foreach ($lockedOrder->items as $item) {
                    if (! $item->product_id) {
                        continue;
                    }

                    $product = Product::query()->lockForUpdate()->find($item->product_id);

                    if (! $product) {
                        continue;
                    }

                    $variant = $item->product_variant_id
                        ? ProductVariant::query()->lockForUpdate()->find($item->product_variant_id)
                        : null;
                    $quantityAfter = max(0, (int) ($variant?->stock_quantity ?? $product->stock_quantity) - $item->quantity);

                    if ($variant) {
                        $variant->update(['stock_quantity' => $quantityAfter]);
                    } else {
                        $product->update(['stock_quantity' => $quantityAfter]);
                    }

                    InventoryMovement::query()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'user_id' => $validActorId,
                        'quantity_delta' => -$item->quantity,
                        'quantity_after' => $quantityAfter,
                        'reason' => 'order_restored',
                        'reference' => $lockedOrder->number,
                    ]);
                }
            }

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'user_id' => $validActorId,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'note' => $note,
                'visible_to_customer' => true,
            ]);

            DB::afterCommit(fn (): mixed => $this->sendStatusEmail($lockedOrder->refresh(), $toStatus));
        });
    }

    private function sendStatusEmail(Order $order, string $status): void
    {
        $templateKey = match ($status) {
            'confirmed' => 'order-confirmed',
            'shipped' => 'order-shipped',
            'delivered' => 'order-delivered',
            'cancelled' => 'order-cancelled',
            'return_requested' => 'order-return-requested',
            default => null,
        };

        if (! $templateKey || ! filled($order->email)) {
            return;
        }

        // Only send if SMTP is active
        if ($this->emailTemplates && ! $this->emailTemplates->isSmtpActive()) {
            return;
        }

        $customerName = $order->user?->name ?? $order->email;
        $rendered = $this->emailTemplates->render(
            $templateKey,
            'Update for order '.$order->number,
            'Hello {{ customer_name }}, the status of order {{ order_number }} is now '.$status.'.',
            ['customer_name' => $customerName, 'order_number' => $order->number],
        );

        try {
            Mail::to($order->email)->send(new RenderedEmail($rendered['subject'], $rendered['html']));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
