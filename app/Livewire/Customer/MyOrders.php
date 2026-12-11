<?php

namespace App\Livewire\Customer;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Pesanan & Antrean Saya — BASOKU')]
class MyOrders extends Component
{
    use WithPagination;

    #[Url]
    public string $statusFilter = 'all';

    public ?int $selectedOrderId = null;

    /**
     * Defense-in-depth: pastikan selalu terautentikasi pada setiap lifecycle request.
     */
    public function boot(): void
    {
        if (! Auth::check()) {
            abort(403);
        }
    }

    public function filterByStatus(string $status): void
    {
        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function selectOrder(int $orderId): void
    {
        $this->selectedOrderId = ($this->selectedOrderId === $orderId) ? null : $orderId;
    }

    /**
     * Batalkan pesanan milik pelanggan sendiri secara atomik (lockForUpdate) selama status masih 'pending'.
     */
    public function cancelOrder(int $orderId): void
    {
        $userId = Auth::id();

        $result = DB::transaction(function () use ($orderId, $userId): array {
            $order = Order::query()
                ->where('user_id', $userId)
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return ['outcome' => 'not_found'];
            }

            if (Order::normalizeStatus((string) $order->status) !== 'pending') {
                return ['outcome' => 'not_pending'];
            }

            $order->update([
                'status' => 'cancelled',
                'cancelled_by' => 'customer',
                'cancelled_at' => now(),
            ]);

            return [
                'outcome' => 'cancelled',
                'code' => $order->orderCode(),
            ];
        });

        if ($result['outcome'] === 'not_found') {
            return;
        }

        if ($result['outcome'] === 'not_pending') {
            session()->flash('order_error', 'Pesanan yang sudah diproses, selesai, atau dibatalkan tidak dapat dibatalkan secara mandiri.');

            return;
        }

        session()->flash('order_notice', "Pesanan {$result['code']} berhasil dibatalkan.");
    }

    public function render(): View
    {
        $userId = Auth::id();

        $query = Order::query()
            ->where('user_id', $userId);

        if ($this->statusFilter !== 'all') {
            $query->whereIn('status', Order::aliasesFor($this->statusFilter));
        }

        $orders = (clone $query)->latest()->paginate(8);
        if ($orders->currentPage() > $orders->lastPage() && $orders->lastPage() >= 1) {
            $this->setPage($orders->lastPage());
            $orders = (clone $query)->latest()->paginate(8, ['*'], 'page', $orders->lastPage());
        }

        if ($this->selectedOrderId !== null) {
            $orders->getCollection()->firstWhere('id', $this->selectedOrderId)?->load('orderItems');
        }

        $rawStatusCounts = Order::query()
            ->where('user_id', $userId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->get();

        $counts = [
            'all' => 0,
            'pending' => 0,
            'processing' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];

        foreach ($rawStatusCounts as $row) {
            $total = (int) $row->total;
            $counts['all'] += $total;
            $canonical = Order::normalizeStatus((string) $row->status);
            if (array_key_exists($canonical, $counts)) {
                $counts[$canonical] += $total;
            }
        }

        return view('livewire.customer.my-orders', [
            'orders' => $orders,
            'counts' => $counts,
            'hasActiveOrders' => ($counts['pending'] + $counts['processing']) > 0,
        ]);
    }
}
