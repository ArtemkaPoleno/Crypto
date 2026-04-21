<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Крипто Портфель</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white min-h-screen p-10">

    <div class="max-w-6xl mx-auto">
        <h1 class="text-4xl font-bold mb-8 text-green-400">🚀 Мой Крипто Портфель</h1>

        @if(session('success'))
            <div class="bg-green-600 text-white p-4 rounded mb-6">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="bg-red-600 text-white p-4 rounded mb-6">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Общая статистика -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-gray-800 p-6 rounded-lg shadow-lg">
                <h3 class="text-gray-400 text-sm">Вложено</h3>
                <p class="text-2xl font-bold">${{ number_format($totalInvested, 2) }}</p>
            </div>
            <div class="bg-gray-800 p-6 rounded-lg shadow-lg">
                <h3 class="text-gray-400 text-sm">Текущая стоимость</h3>
                <p class="text-2xl font-bold">${{ number_format($totalCurrentValue, 2) }}</p>
            </div>
            <div class="bg-gray-800 p-6 rounded-lg shadow-lg border {{ $totalProfit >= 0 ? 'border-green-500' : 'border-red-500' }}">
                <h3 class="text-gray-400 text-sm">PnL (Прибыль/Убыток)</h3>
                <p class="text-2xl font-bold {{ $totalProfit >= 0 ? 'text-green-400' : 'text-red-400' }}">
                    ${{ number_format($totalProfit, 2) }} ({{ number_format($totalProfitPercent, 2) }}%)
                </p>
            </div>
        </div>

        <!-- Форма добавления с поиском -->
        <div class="bg-gray-800 p-6 rounded-lg mb-10">
            <h2 class="text-xl font-bold mb-4">Добавить актив</h2>
            <form action="{{ route('holdings.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-6 gap-4">
                @csrf
                
                <!-- Поиск монеты -->
                <div class="md:col-span-2 relative">
                    <label class="block text-gray-400 text-sm mb-1">Поиск монеты</label>
                    <input 
                        type="text" 
                        id="coinSearch" 
                        placeholder="Начни вводить (например, Ton)..." 
                        class="w-full p-2 rounded bg-gray-700 text-white focus:outline-none focus:ring-2 focus:ring-green-500"
                        autocomplete="off"
                    >
                    <input type="hidden" name="coin_id" id="coinId">
                    <input type="hidden" name="coin_name" id="coinName">
                    <input type="hidden" name="symbol" id="coinSymbol">
                    
                    <!-- Выпадающий список -->
                    <div id="searchResults" class="absolute z-50 w-full bg-gray-700 rounded mt-1 max-h-60 overflow-y-auto hidden"></div>
                </div>

                <div>
                    <label class="block text-gray-400 text-sm mb-1">Монета</label>
                    <input type="text" id="selectedCoin" placeholder="Выберите из поиска" class="w-full p-2 rounded bg-gray-600 text-white" readonly>
                </div>

                <div>
                    <label class="block text-gray-400 text-sm mb-1">Кол-во</label>
                    <input type="number" step="any" name="amount" placeholder="1.5" class="w-full p-2 rounded bg-gray-700 text-white" required>
                </div>

                <div>
                    <label class="block text-gray-400 text-sm mb-1">Цена покупки ($)</label>
                    <input type="number" step="any" name="buy_price" placeholder="100" class="w-full p-2 rounded bg-gray-700 text-white" required>
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full bg-green-600 hover:bg-green-500 p-2 rounded font-bold">Добавить</button>
                </div>
            </form>
        </div>

        <!-- Таблица -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="text-gray-400 border-b border-gray-700">
                        <th class="p-4">Монета</th>
                        <th class="p-4">Кол-во</th>
                        <th class="p-4">Ср. вход</th>
                        <th class="p-4">Текущая цена</th>
                        <th class="p-4">Стоимость</th>
                        <th class="p-4">PnL</th>
                        <th class="p-4">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($portfolioData as $item)
                        <tr class="border-b border-gray-800 hover:bg-gray-800 transition">
                            <td class="p-4 font-bold">{{ $item['name'] }} <span class="text-gray-500 text-sm">{{ $item['symbol'] }}</span></td>
                            <td class="p-4">{{ $item['amount'] }}</td>
                            <td class="p-4">${{ number_format($item['buy_price'], 2) }}</td>
                            <td class="p-4">${{ number_format($item['current_price'], 2) }}</td>
                            <td class="p-4 font-bold">${{ number_format($item['current_value'], 2) }}</td>
                            <td class="p-4 {{ $item['profit'] >= 0 ? 'text-green-400' : 'text-red-400' }}">
                                ${{ number_format($item['profit'], 2) }} <br>
                                <span class="text-xs">({{ number_format($item['profit_percent'], 2) }}%)</span>
                            </td>
                            <td class="p-4">
                                <form action="{{ route('holdings.destroy', $item['id']) }}" method="POST" onsubmit="return confirm('Удалить?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-500 hover:text-red-400">✕</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-500">Портфель пуст. Добавь первую монету!</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Получаем элементы
        const searchInput = document.getElementById('coinSearch');
        const resultsBox = document.getElementById('searchResults');
        const coinIdInput = document.getElementById('coinId');
        const coinNameInput = document.getElementById('coinName');
        const coinSymbolInput = document.getElementById('coinSymbol');
        const selectedCoinInput = document.getElementById('selectedCoin');

        // Если элементов нет - выходим, чтобы не было ошибок
        if (!searchInput || !resultsBox) {
            console.warn('Элементы поиска не найдены на странице');
            return;
        }

        let debounceTimer;

        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            clearTimeout(debounceTimer);
            
            if (query.length < 2) {
                resultsBox.classList.add('hidden');
                resultsBox.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(() => {
                const url = `/api/search-coin?q=${encodeURIComponent(query)}&_t=${Date.now()}`;
                
                fetch(url)
                    .then(res => {
                        if (!res.ok) throw new Error(`HTTP ${res.status}`);
                        return res.json();
                    })
                    .then(data => {
                        console.log('API Response:', data);
                        
                        // 🔥 ГЛАВНЫЙ ФИКС: CoinGecko возвращает {coins: [...]}
                        let coinsArray = [];
                        if (Array.isArray(data)) {
                            coinsArray = data;
                        } else if (data && Array.isArray(data.coins)) {
                            coinsArray = data.coins;
                        }
                        
                        resultsBox.innerHTML = '';
                        
                        if (coinsArray.length === 0) {
                            resultsBox.innerHTML = '<div class="p-2 text-gray-400">Ничего не найдено</div>';
                            resultsBox.classList.remove('hidden');
                            return;
                        }

                        coinsArray.slice(0, 10).forEach(coin => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-600 cursor-pointer flex items-center gap-2 border-b border-gray-700';
                            div.innerHTML = `
                                ${coin.thumb ? `<img src="${coin.thumb}" class="w-5 h-5 rounded">` : ''}
                                <span class="font-bold">${coin.name}</span>
                                <span class="text-gray-400 text-sm uppercase">${coin.symbol}</span>
                            `;
                            
                            div.addEventListener('click', () => {
                                coinIdInput.value = coin.id;
                                coinNameInput.value = coin.name;
                                coinSymbolInput.value = coin.symbol.toUpperCase();
                                selectedCoinInput.value = `${coin.name} (${coin.symbol.toUpperCase()})`;
                                searchInput.value = '';
                                resultsBox.classList.add('hidden');
                                resultsBox.innerHTML = '';
                            });
                            
                            resultsBox.appendChild(div);
                        });

                        resultsBox.classList.remove('hidden');
                    })
                    .catch(err => {
                        console.error('Search error:', err);
                        resultsBox.innerHTML = `<div class="p-2 text-red-400">Ошибка поиска</div>`;
                        resultsBox.classList.remove('hidden');
                    });
            }, 300);
        });

        // Закрыть поиск при клике вне
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !resultsBox.contains(e.target)) {
                resultsBox.classList.add('hidden');
                resultsBox.innerHTML = '';
            }
        });
    });
</script>

</body>
</html>