<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">
            {{ __('股市分析儀表板') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- 登入紀錄 -->
            <div class="bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6 border border-gray-700">
                <h3 class="text-lg font-medium text-gray-200 mb-4">最近登入活動</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-700">
                        <thead class="bg-gray-900/50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">狀態</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">嘗試信箱</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">IP 位址</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">時間</th>
                            </tr>
                        </thead>
                        <tbody class="bg-gray-800 divide-y divide-gray-700">
                            @forelse ($loginLogs as $log)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @if($log->status == 'success') <span style="color: lime;">成功</span> @else <span class="text-red-500">失敗</span> @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">{{ $log->email_attempt ?? 'N/A' }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">{{ $log->ip_address ?? 'N/A' }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">{{ $log->created_at->timezone('Asia/Taipei')->format('Y-m-d H:i:s') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-500">無登入紀錄</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column: Chart -->
                <div class="lg:col-span-2">
                    <div class="bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6 border border-gray-700">
                        <h3 class="text-lg font-medium text-gray-200 mb-4">股價趨勢視覺化</h3>
                        <div class="flex flex-col md:flex-row gap-4 mb-4 items-center">
                            <input type="text" id="chartStockId" placeholder="輸入股票代號" class="form-input w-full md:w-auto bg-gray-900 text-gray-300 border-gray-600 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            <select id="chartYear" class="form-select w-full md:w-auto bg-gray-900 text-gray-300 border-gray-600 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="2025">2025年</option>
                            </select>
                            <select id="chartMonth" class="form-select w-full md:w-auto bg-gray-900 text-gray-300 border-gray-600 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                @foreach(range(1, 12) as $month)
                                    <option value="{{ $month }}" {{ $month == 7 ? 'selected' : '' }}>{{ $month }}月</option>
                                @endforeach
                            </select>
                            <select id="chartType" class="form-select w-full md:w-auto bg-gray-900 text-gray-300 border-gray-600 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="line">多線折線圖</option>
                                <option value="candlestick">K線圖</option>
                            </select>
                            <button id="updateChartBtn" class="w-full md:w-auto inline-flex items-center justify-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 active:bg-indigo-700">繪製圖表</button>
                        </div>
                        <div id="chartContainer" class="bg-gray-900/50 p-4 rounded-lg" style="height: 400px;">
                            <canvas id="stockPriceChart"></canvas>
                            <p id="chartPlaceholder" class="text-gray-500 text-center pt-16">請輸入股票代號並點擊「繪製圖表」以生成價格趨勢圖。</p>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Tabbed Queries -->
                <div class="lg:col-span-1">
                    <div class="bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg border border-gray-700">
                        <!-- Tabs -->
                        <div class="border-b border-gray-700">
                            <nav class="-mb-px flex" aria-label="Tabs">
                                <button class="tab-btn bg-gray-900/50 text-indigo-400 w-1/3 py-4 px-1 text-center border-b-2 border-indigo-500 font-medium text-sm" data-tab="tab-stock-query">個股查詢</button>
                                <button class="tab-btn text-gray-400 hover:text-gray-200 hover:border-gray-500 w-1/3 py-4 px-1 text-center border-b-2 border-transparent font-medium text-sm" data-tab="tab-industry-query">產業查詢</button>
                                <button class="tab-btn text-gray-400 hover:text-gray-200 hover:border-gray-500 w-1/3 py-4 px-1 text-center border-b-2 border-transparent font-medium text-sm" data-tab="tab-range-query">區間查詢</button>
                            </nav>
                        </div>
                        
                        <div class="p-6">
                            <!-- Tab Panels -->
                            <div id="tab-stock-query" class="tab-panel space-y-4">
                                <input type="text" id="queryStockCode" placeholder="股票代號" class="form-input w-full bg-gray-900 text-gray-300 border-gray-600 rounded-md shadow-sm">
                                <input type="date" id="queryDate" class="form-input w-full bg-gray-900 text-gray-300 border-gray-600 rounded-md shadow-sm" style="color-scheme: dark;">
                                <div class="flex space-x-4">
                                    <button id="queryStockPriceBtn" class="w-full inline-flex items-center justify-center px-4 py-2 bg-gray-600 border-transparent rounded-md font-semibold text-xs text-white uppercase hover:bg-gray-500">查詢股價</button>
                                    <button id="queryStockInfoBtn" class="w-full inline-flex items-center justify-center px-4 py-2 bg-gray-600 border-transparent rounded-md font-semibold text-xs text-white uppercase hover:bg-gray-500">查詢資訊</button>
                                </div>
                                <div id="stockQueryResult" class="mt-4 text-sm text-gray-400 space-y-2"></div>
                            </div>

                            <div id="tab-industry-query" class="tab-panel hidden space-y-4">
                                <select id="industrySelect" class="form-select w-full bg-gray-900 text-gray-300 border-gray-600 rounded-md shadow-sm">
                                    <option value="">選擇一個產業</option>
                                    @foreach ($industries as $industry) <option value="{{ $industry->id }}">{{ $industry->name }}</option> @endforeach
                                </select>
                                <button id="queryByIndustryBtn" class="w-full inline-flex items-center justify-center px-4 py-2 bg-gray-600 border-transparent rounded-md font-semibold text-xs text-white uppercase hover:bg-gray-500">查詢該產業股票</button>
                                <div id="industryQueryResult" class="mt-4 text-sm text-gray-400 h-40 overflow-y-auto"></div>
                            </div>

                            <div id="tab-range-query" class="tab-panel hidden space-y-4">
                                <input type="text" id="rangeStockCode" placeholder="股票代號" class="form-input w-full bg-gray-900 text-gray-300 border-gray-600 rounded-md shadow-sm">
                                <div class="flex space-x-4">
                                    <input type="date" id="rangeStartDate" class="form-input w-full bg-gray-900 text-gray-300 border-gray-600 rounded-md shadow-sm" placeholder="開始日期" style="color-scheme: dark;">
                                    <input type="date" id="rangeEndDate" class="form-input w-full bg-gray-900 text-gray-300 border-gray-600 rounded-md shadow-sm" placeholder="結束日期" style="color-scheme: dark;">
                                </div>
                                <button id="queryRangeHighestBtn" class="w-full inline-flex items-center justify-center px-4 py-2 bg-gray-600 border-transparent rounded-md font-semibold text-xs text-white uppercase hover:bg-gray-500">查詢區間最高價</button>
                                <div id="rangeHighestResult" class="mt-4 text-sm text-gray-400"></div>
                            </div>
                        </div>

                        <!-- Accordion for History -->
                        <div id="history-accordion" class="border-t border-gray-700">
                            <div id="history-accordion-header" class="p-6 cursor-pointer flex justify-between items-center hover:bg-gray-700/50">
                                <h3 class="text-lg font-medium text-gray-200">查詢紀錄</h3>
                                <svg id="history-arrow" class="w-5 h-5 text-gray-400 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                            </div>
                            <div id="history-accordion-content" class="px-6 pb-6 hidden">
                                <div id="queryHistoryContainer" class="space-y-2 h-64 overflow-y-auto"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-chart-financial@0.2.0/dist/chartjs-chart-financial.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        let stockChart = null;

        const showResult = (element, html) => { element.innerHTML = html; };
        const showError = (element, message) => { element.innerHTML = `<p class="text-red-400">${message}</p>`; };
        const formatDate = (dateString) => dateString ? dateString.split('T')[0] : 'N/A';

        // --- TABS --- 
        const tabs = document.querySelectorAll('.tab-btn');
        const panels = document.querySelectorAll('.tab-panel');
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(t => {
                    t.classList.remove('bg-gray-900/50', 'text-indigo-400', 'border-indigo-500');
                    t.classList.add('text-gray-400', 'hover:text-gray-200', 'hover:border-gray-500', 'border-transparent');
                });
                panels.forEach(p => p.classList.add('hidden'));

                tab.classList.add('bg-gray-900/50', 'text-indigo-400', 'border-indigo-500');
                tab.classList.remove('text-gray-400', 'hover:text-gray-200', 'hover:border-gray-500', 'border-transparent');
                document.getElementById(tab.dataset.tab).classList.remove('hidden');
            });
        });

        // --- ACCORDION --- 
        const accordionHeader = document.getElementById('history-accordion-header');
        const accordionContent = document.getElementById('history-accordion-content');
        const accordionArrow = document.getElementById('history-arrow');
        accordionHeader.addEventListener('click', () => {
            const isHidden = accordionContent.classList.contains('hidden');
            accordionContent.classList.toggle('hidden');
            accordionArrow.classList.toggle('rotate-180', isHidden);
            if (isHidden) {
                fetchAndRenderHistory();
            }
        });

        // --- HISTORY --- 
        const queryHistoryContainer = document.getElementById('queryHistoryContainer');
        const fetchAndRenderHistory = () => {
            showResult(queryHistoryContainer, '<p class="text-gray-500">載入中...</p>');
            fetch('{{ route("dashboard.query_history_details") }}')
                .then(res => res.json())
                .then(logs => {
                    let html = '';
                    if (logs.length === 0) {
                        html = '<p class="text-gray-500 text-center">尚無查詢紀錄</p>';
                    } else {
                        logs.forEach(log => {
                            const cleanDate = formatDate(log.date);
                            html += `
                            <div class="history-item p-3 bg-gray-900/50 rounded-md cursor-pointer hover:bg-gray-700/80" data-stock-id="${log.stock_id}" data-date="${cleanDate}">
                                <div class="flex justify-between items-center">
                                    <span class="font-semibold text-gray-300">${log.stock_id} - ${log.stock_name}</span>
                                    <span class="text-gray-500 text-xs">${cleanDate}</span>
                                </div>`;
                            if (log.details) {
                                html += `
                                <div class="mt-2 pt-2 border-t border-gray-700 text-xs text-gray-400 space-y-1">
                                    <p>開盤: ${log.details.open_price} / 收盤: ${log.details.close_price}</p>
                                    <p>最高: ${log.details.high_price} / 最低: ${log.details.low_price}</p>
                                    <p>成交量: ${log.details.volume}</p>
                                </div>`;
                            }
                            html += '</div>';
                        });
                    }
                    showResult(queryHistoryContainer, html);
                })
                .catch(() => showError(queryHistoryContainer, '無法載入查詢紀錄。'));
        };

        const handleQuerySuccess = () => {
            if (!accordionContent.classList.contains('hidden')) {
                setTimeout(fetchAndRenderHistory, 200);
            }
        };

        // --- API CALLS --- 
        const queryStockPriceBtn = document.getElementById('queryStockPriceBtn');
        queryStockPriceBtn.addEventListener('click', () => {
            const stockId = document.getElementById('queryStockCode').value;
            const date = document.getElementById('queryDate').value;
            const resultEl = document.getElementById('stockQueryResult');
            if (!stockId || !date) return showError(resultEl, '請輸入股票代號和日期');

            fetch(`/dashboard/stock-price/${stockId}/${date}`)
                .then(res => res.json()).then(data => {
                    if (data.error) return showError(resultEl, data.error);
                    showResult(resultEl, `<p><strong>日期:</strong> ${formatDate(data.date)}</p><p><strong>開盤價:</strong> ${data.open_price}</p><p><strong>收盤價:</strong> ${data.close_price}</p><p><strong>最高價:</strong> ${data.high_price}</p><p><strong>最低價:</strong> ${data.low_price}</p><p><strong>成交量:</strong> ${data.volume}</p>`);
                    handleQuerySuccess();
                }).catch(() => showError(resultEl, '查詢失敗'));
        });

        document.getElementById('queryStockInfoBtn').addEventListener('click', () => {
            const stockId = document.getElementById('queryStockCode').value;
            const resultEl = document.getElementById('stockQueryResult');
            if (!stockId) return showError(resultEl, '請輸入股票代號');

            fetch(`/dashboard/stock-info/${stockId}`)
                .then(res => res.json()).then(data => {
                    if (data.error) return showError(resultEl, data.error);
                    showResult(resultEl, `<p><strong>代號:</strong> ${data.id}</p><p><strong>公司:</strong> ${data.name}</p><p><strong>產業:</strong> ${data.industry.name}</p><p><strong>上市日期:</strong> ${formatDate(data.listing_date)}</p>`);
                }).catch(() => showError(resultEl, '查詢失敗'));
        });

        document.getElementById('queryByIndustryBtn').addEventListener('click', () => {
            const industryId = document.getElementById('industrySelect').value;
            const resultEl = document.getElementById('industryQueryResult');
            if (!industryId) return showError(resultEl, '請選擇一個產業');

            fetch(`/dashboard/stocks-by-industry/${industryId}`)
                .then(res => res.json()).then(data => {
                    if (data.error) return showError(resultEl, data.error);
                    if (data.length === 0) return showResult(resultEl, '<p>該產業無股票資料。</p>');
                    let html = '<ul class="list-disc list-inside space-y-1">';
                    data.forEach(stock => { html += `<li>${stock.id} - ${stock.name}</li>`; });
                    showResult(resultEl, html + '</ul>');
                }).catch(() => showError(resultEl, '查詢失敗'));
        });

        document.getElementById('queryRangeHighestBtn').addEventListener('click', () => {
            const stockId = document.getElementById('rangeStockCode').value;
            const startDate = document.getElementById('rangeStartDate').value;
            const endDate = document.getElementById('rangeEndDate').value;
            const resultEl = document.getElementById('rangeHighestResult');
            if (!stockId || !startDate || !endDate) return showError(resultEl, '請填寫所有欄位');

            fetch(`/dashboard/highest-price-in-range/${stockId}?start_date=${startDate}&end_date=${endDate}`)
                .then(res => res.json()).then(data => {
                    if (data.error) return showError(resultEl, data.error);
                    showResult(resultEl, `<p><strong>區間最高價:</strong> <span class="text-green-400 font-bold">${data.highest_price}</span></p><p><strong>發生日期:</strong> ${formatDate(data.date)}</p>`);
                    handleQuerySuccess();
                }).catch(() => showError(resultEl, '查詢失敗'));
        });

        document.getElementById('updateChartBtn').addEventListener('click', () => {
            const stockId = document.getElementById('chartStockId').value;
            const year = document.getElementById('chartYear').value;
            const month = document.getElementById('chartMonth').value;
            const chartType = document.getElementById('chartType').value;
            const chartPlaceholder = document.getElementById('chartPlaceholder');

            if (!stockId) { chartPlaceholder.innerText = '請先輸入股票代號。'; return; }
            chartPlaceholder.innerText = '圖表載入中...';
            chartPlaceholder.classList.remove('hidden');
            if(stockChart) stockChart.destroy();

            fetch(`/dashboard/stock-price-history/${stockId}/${year}/${month}`)
                .then(res => res.json()).then(data => {
                    if (data.error || data.length === 0) {
                        chartPlaceholder.innerText = data.error || `找不到該股票在 ${year}年${month}月 的價格歷史資料。`;
                        chartPlaceholder.classList.remove('hidden');
                        return;
                    }
                    chartPlaceholder.classList.add('hidden');
                    const ctx = document.getElementById('stockPriceChart').getContext('2d');

                    if (chartType === 'line') {
                        stockChart = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: data.map(d => formatDate(d.date)),
                                datasets: [{
                                    label: '收盤價',
                                    data: data.map(d => d.close_price),
                                    borderColor: '#4f46e5', backgroundColor: '#4f46e5', tension: 0.1
                                }, {
                                    label: '開盤價',
                                    data: data.map(d => d.open_price),
                                    borderColor: '#10b981', backgroundColor: '#10b981', tension: 0.1, hidden: true
                                }, {
                                    label: '最高價',
                                    data: data.map(d => d.high_price),
                                    borderColor: '#22c55e', backgroundColor: '#22c55e', tension: 0.1, hidden: true
                                }, {
                                    label: '最低價',
                                    data: data.map(d => d.low_price),
                                    borderColor: '#ef4444', backgroundColor: '#ef4444', tension: 0.1, hidden: true
                                }]
                            },
                            options: {
                                responsive: true, maintainAspectRatio: false,
                                scales: { x: { ticks: { color: '#9ca3af' }, grid: { color: 'rgba(255, 255, 255, 0.1)' } }, y: { ticks: { color: '#9ca3af' }, grid: { color: 'rgba(255, 255, 255, 0.1)' } } },
                                plugins: { legend: { labels: { color: '#d1d5db' } } }
                            }
                        });
                    } else { // Candlestick
                        const candlestickData = data.map(d => ({
                            x: new Date(d.date).valueOf(),
                            o: d.open_price,
                            h: d.high_price,
                            l: d.low_price,
                            c: d.close_price
                        }));

                        stockChart = new Chart(ctx, {
                            type: 'candlestick',
                            data: {
                                datasets: [{
                                    label: `${stockId} K線圖`,
                                    data: candlestickData,
                                    color: {
                                        up: '#ef4444',      // Red for up
                                        down: '#22c55e',    // Green for down
                                        unchanged: '#9ca3af' // Gray for unchanged
                                    }
                                }]
                            },
                            options: {
                                responsive: true, maintainAspectRatio: false,
                                scales: {
                                    x: { 
                                        type: 'timeseries',
                                        ticks: { source: 'labels', color: '#9ca3af' }, 
                                        grid: { color: 'rgba(255, 255, 255, 0.1)' } 
                                    },
                                    y: { ticks: { color: '#9ca3af' }, grid: { color: 'rgba(255, 255, 255, 0.1)' } }
                                },
                                plugins: { legend: { labels: { color: '#d1d5db' } } }
                            }
                        });
                    }
                    handleQuerySuccess();
                }).catch((err) => {
                    chartPlaceholder.innerText = '圖表載入失敗，請檢查網路或伺服器狀態。';
                    chartPlaceholder.classList.remove('hidden');
                });
        });

        queryHistoryContainer.addEventListener('click', function(e) {
            const item = e.target.closest('.history-item');
            if (!item) return;
            document.getElementById('queryStockCode').value = item.dataset.stockId;
            document.getElementById('queryDate').value = item.dataset.date;
            tabs[0].click(); // Switch to the first tab
            queryStockPriceBtn.click();
        });
    });
    </script>
    @endpush
</x-app-layout>