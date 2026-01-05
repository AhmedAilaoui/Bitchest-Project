<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\CryptoWallet;
use App\Models\Cryptocurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StatsService
{
    /** KPIs للمستخدم */
    public function forUser(User $user): array
    {
        $wallet = Wallet::where('user_id', $user->id)->first();
        $txCount = 0;
        $buyVolume = 0.0;
        $sellVolume = 0.0;

        if ($wallet) {
            $transactions = Transaction::whereHas('cryptoWallet', function ($query) use ($wallet) {
                $query->where('wallet_id', $wallet->id);
            })->get();
            $txCount = $transactions->count();
            $buyVolume  = (float) $transactions->where('type', 'BUY')
                ->sum(fn($t) => (float)$t->price * (float)$t->quantity);
            $sellVolume = (float) $transactions->where('type', 'SELL')
                ->sum(fn($t) => (float)$t->price * (float)$t->quantity);
        }

        $holdings = $wallet
            ? CryptoWallet::where('wallet_id', $wallet->id)->count()
            : 0;

        return [
            'transactions_count' => $txCount,
            'buy_volume_eur'     => round($buyVolume, 2),
            'sell_volume_eur'    => round($sellVolume, 2),
            'holdings_count'     => $holdings,
            'cash_balance'       => $wallet ? (float)$wallet->balance : 0.0,
            'currency'           => $wallet ? $wallet->currency : 'EUR',
        ];
    }

    /** KPIs للإدمن (داشبورد عام) */
    public function forAdmin(): array
    {
        // Users
        $totalUsers  = User::count();
        $adminsCount = User::where('role', 'admin')->count();
        $clientsCount = $totalUsers - $adminsCount;

        // Wallets & balances
        $totalWallets = Wallet::count();
        $totalCash    = (float) Wallet::sum('balance');

        // Cryptos
        $totalCryptos = Cryptocurrency::count();
        $inStock      = Cryptocurrency::where('in_stock', true)->count();

        // Transactions & volumes
        $txTotal   = Transaction::count();
        $buyCount  = Transaction::where('type', 'BUY')->count();
        $sellCount = Transaction::where('type', 'SELL')->count();

        // إجمالي حجم التداول باليورو (سعر * كمية)
        $allTransactions = Transaction::all();
        $buyVolume  = (float) $allTransactions->where('type', 'BUY')
            ->sum(fn($t) => (float)$t->price * (float)$t->quantity);
        $sellVolume = (float) $allTransactions->where('type', 'SELL')
            ->sum(fn($t) => (float)$t->price * (float)$t->quantity);

        // Top 5 cryptos حسب عدد المعاملات
        $topCryptos = DB::table('transactions')
            ->join('crypto_wallets', 'transactions.crypto_wallet_id', '=', 'crypto_wallets.id')
            ->join('cryptocurrencies', 'crypto_wallets.cryptocurrency_id', '=', 'cryptocurrencies.id')
            ->select('cryptocurrencies.id', 'cryptocurrencies.name', 'cryptocurrencies.symbol', 'cryptocurrencies.image', 'cryptocurrencies.current_price', DB::raw('COUNT(*) as tx_count'))
            ->groupBy('cryptocurrencies.id', 'cryptocurrencies.name', 'cryptocurrencies.symbol', 'cryptocurrencies.image', 'cryptocurrencies.current_price')
            ->orderByDesc('tx_count')
            ->limit(5)
            ->get()
            ->map(fn($row) => [
                'id'       => $row->id,
                'name'     => $row->name,
                'symbol'   => $row->symbol,
                'image'    => $row->image,
                'price'    => (float) $row->current_price,
                'tx_count' => (int) $row->tx_count,
            ]);

        // نمو المستخدمين و المعاملات في آخر 7 أيام (sparkline-ready)
        $usersLast7 = $this->countPerDay('users', 'created_at', 7);
        $txLast7    = $this->countPerDay('transactions', 'created_at', 7);

        // اختياري: طلبات العملاء إذا كانت موجودة
        $clientRequests = null;
        if (Schema::hasTable('client_requests')) {
            $clientRequests = [
                'total'    => (int) DB::table('client_requests')->count(),
                'approved' => (int) DB::table('client_requests')->where('is_approved', true)->count(),
                'rejected' => (int) DB::table('client_requests')->where('is_rejected', true)->count(),
                'pending'  => (int) DB::table('client_requests')
                    ->where('is_approved', false)
                    ->where('is_rejected', false)
                    ->count(),
                'last7d'   => $this->countPerDay('client_requests', 'created_at', 7),
            ];
        }

        return [
            'users' => [
                'total'    => $totalUsers,
                'admins'   => $adminsCount,
                'clients'  => $clientsCount,
                'last7d'   => $usersLast7,   // [{date: Y-m-d, count: n}, ...]
            ],
            'wallets' => [
                'total'       => $totalWallets,
                'total_cash'  => round($totalCash, 2),
                'currency'    => 'EUR',
            ],
            'cryptos' => [
                'total'   => $totalCryptos,
                'in_stock' => $inStock,
                'top5'    => $topCryptos,
            ],
            'transactions' => [
                'total'       => $txTotal,
                'buys'        => $buyCount,
                'sells'       => $sellCount,
                'buy_volume'  => round($buyVolume, 2),
                'sell_volume' => round($sellVolume, 2),
                'last7d'      => $txLast7,   // [{date, count}]
            ],
            'client_requests' => $clientRequests, // null إذا ما فماش table
        ];
    }

    /** Helper: يحسب عدد السجلات لكل يوم آخر N أيام */
    protected function countPerDay(string $table, string $column, int $days = 7): array
    {
        // نبني مصفوفة الأيام بالـ0
        $map = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $map[$d] = 0;
        }

        $rows = DB::table($table)
            ->select(DB::raw("DATE($column) as d"), DB::raw('COUNT(*) as c'))
            ->where($column, '>=', now()->subDays($days)->startOfDay())
            ->groupBy('d')
            ->orderBy('d')
            ->get();

        foreach ($rows as $r) {
            $map[$r->d] = (int) $r->c;
        }

        // رجّعها tableau مرتب للـUI
        return collect($map)->map(fn($c, $d) => ['date' => $d, 'count' => $c])->values()->all();
    }
}
