<?php

namespace App\Http\Controllers;

use App\Models\Holding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PortfolioController extends Controller
{
    
    public function index()
{
    // 1. Инициализируем ВСЕ переменные заранее (защита от undefined)
    $portfolioData = [];
    $totalInvested = 0;
    $totalCurrentValue = 0;
    $totalProfit = 0;
    $totalProfitPercent = 0;

    $holdings = Holding::all();

    // Если пусто — сразу отдаем вьюху с нулями
    if ($holdings->isEmpty()) {
        return view('portfolio', compact(
            'portfolioData', 
            'totalInvested', 
            'totalCurrentValue', 
            'totalProfit', 
            'totalProfitPercent'
        ));
    }

    foreach ($holdings as $holding) {
        try {
            $coinId = $holding->coin_id ?? strtolower($holding->symbol);
            
            // Запрос к API с таймаутом (чтобы не висело вечно)
            $response = Http::timeout(5)->get("https://api.coingecko.com/api/v3/simple/price", [
                'ids' => $coinId,
                'vs_currencies' => 'usd'
            ]);

            $currentPrice = 0;
            if ($response->successful() && isset($response[$coinId]['usd'])) {
                $currentPrice = $response[$coinId]['usd'];
            }

            $invested = $holding->amount * $holding->buy_price;
            $currentValue = $holding->amount * $currentPrice;
            $profit = $currentValue - $invested;
            $profitPercent = $invested > 0 ? ($profit / $invested) * 100 : 0;

            $portfolioData[] = [
                'id' => $holding->id,
                'name' => $holding->coin_name,
                'symbol' => strtoupper($holding->symbol),
                'amount' => $holding->amount,
                'buy_price' => $holding->buy_price,
                'current_price' => $currentPrice,
                'invested' => $invested,
                'current_value' => $currentValue,
                'profit' => $profit,
                'profit_percent' => $profitPercent,
            ];

            $totalInvested += $invested;
            $totalCurrentValue += $currentValue;
            
        } catch (\Exception $e) {
            // Если одна монета упала — не ломаем всю страницу, просто пропускаем
            \Log::warning("Ошибка при загрузке цены для {$holding->symbol}: " . $e->getMessage());
            continue;
        }
    }

    // Считаем общий PnL только если есть что считать
    $totalProfit = $totalCurrentValue - $totalInvested;
    $totalProfitPercent = $totalInvested > 0 ? ($totalProfit / $totalInvested) * 100 : 0;

    return view('portfolio', compact(
        'portfolioData', 
        'totalInvested', 
        'totalCurrentValue', 
        'totalProfit', 
        'totalProfitPercent'
    ));
}

    public function searchCoin(Request $request)
{
    $query = $request->get('q');
    
    \Log::info("🔍 Search query: {$query}");

    if (!$query || strlen($query) < 2) {
        return response()->json([]);
    }

    try {
        // 🔥 ИСПОЛЬЗУЕМ ПУБЛИЧНЫЙ ЭНДПОИНТ (без ключа)
        $response = Http::timeout(10)
            ->withUserAgent('Mozilla/5.0') // Некоторые сервера блокируют без User-Agent
            ->get("https://api.coingecko.com/api/v3/search", [
                'query' => $query
            ]);

        \Log::info("📡 CoinGecko status: " . $response->status());

        if (!$response->successful()) {
            \Log::error("❌ API Error: " . $response->status() . " - " . $response->body());
            
            // Если 429 - это лимит
            if ($response->status() == 429) {
                return response()->json([
                    'error' => 'Rate limit. Подожди 1-2 минуты.',
                    'retry_after' => 60
                ], 429);
            }
            
            return response()->json([]);
        }

        $data = $response->json();
        \Log::info("📦 Raw response keys: " . json_encode(array_keys($data ?? [])));

        // CoinGecko возвращает {coins: [...], exchanges: [...], ...}
        $coins = $data['coins'] ?? [];
        
        if (empty($coins)) {
            \Log::warning("⚠️ No coins found for query: {$query}");
            return response()->json([]);
        }

        $results = array_map(function($coin) {
            return [
                'id' => $coin['id'] ?? '',
                'name' => $coin['name'] ?? '',
                'symbol' => $coin['symbol'] ?? '',
                'thumb' => $coin['thumb'] ?? '',
                'rank' => $coin['market_cap_rank'] ?? null,
            ];
        }, array_slice($coins, 0, 10));

        \Log::info("✅ Returning " . count($results) . " coins");
        return response()->json($results);
        
    } catch (\Exception $e) {
        \Log::error("💥 Exception: " . $e->getMessage());
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

    public function store(Request $request)
    {
        $request->validate([
            'coin_id' => 'required|string',
            'coin_name' => 'required|string',
            'symbol' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'buy_price' => 'required|numeric|min:0',
        ]);

        // Финальная проверка что монета существует
        $response = Http::get("https://api.coingecko.com/api/v3/coins/{$request->coin_id}");
        
        if (!$response->successful()) {
            return back()->withErrors(['coin_id' => 'Монета не найдена в CoinGecko!'])->withInput();
        }

        Holding::create([
            'coin_id' => $request->coin_id,
            'coin_name' => $request->coin_name,
            'symbol' => $request->symbol,
            'amount' => $request->amount,
            'buy_price' => $request->buy_price,
        ]);

        return redirect()->back()->with('success', 'Монета добавлена!');
    }

    public function destroy($id)
    {
        Holding::destroy($id);
        return redirect()->back()->with('success', 'Монета удалена!');
    }
}