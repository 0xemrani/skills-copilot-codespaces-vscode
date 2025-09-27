<?php
/**
 * Plugin Name:       Crypto Price List Widget
 * Description:       یک ویجت پیشرفته برای نمایش لیست قیمت لحظه‌ای ۱۰۰ ارز دیجیتال برتر با استفاده از شورت‌کد [crypto_price_list]. این پلاگین داده‌ها را سمت سرور بارگذاری می‌کند.
 * Version:           2.5
 * Author:            Your Name & Gemini
 * Text Domain:       crypto-price-list
 */

// جلوگیری از دسترسی مستقیم به فایل
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * تابع کمکی برای دریافت داده‌ها از API یا کَش وردپرس
 */
function cpl_get_crypto_data($category_id = 'all') {
    // برای دسته‌بندی‌ها، به دلیل داینامیک بودن، کش نمی‌کنیم
    if ($category_id !== 'all') {
        $api_url = "https://api.coingecko.com/api/v3/coins/markets?vs_currency=usd&category={$category_id}&order=market_cap_desc&per_page=100&page=1&sparkline=true";
    } else {
        // برای لیست اصلی، از کَش استفاده می‌کنیم
        $transient_key = 'cpl_crypto_data_main';
        $cached_data = get_transient($transient_key);
        if (false !== $cached_data) {
            return $cached_data;
        }
        $api_url = 'https://api.coingecko.com/api/v3/coins/markets?vs_currency=usd&order=market_cap_desc&per_page=100&page=1&sparkline=true';
    }

    $response = wp_remote_get($api_url, ['timeout' => 20]);

    if (is_wp_error($response)) {
        return $response;
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (empty($data)) {
        return new WP_Error('api_error', 'پاسخ API خالی یا نامعتبر است.');
    }

    // فقط لیست اصلی را کش می‌کنیم
    if ($category_id === 'all') {
        set_transient($transient_key, $data, 1 * MINUTE_IN_SECONDS); // کش برای ۱ دقیقه
    }

    return $data;
}

/**
 * بارگذاری استایل‌ها فقط در صفحاتی که شورت‌کد وجود دارد (روش استاندارد)
 */
function cpl_enqueue_scripts() {
    global $post;
    if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'crypto_price_list' ) ) {
        wp_enqueue_style(
            'cpl-tailwind',
            'https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css',
            [],
            '2.2.19'
        );
        wp_enqueue_style(
            'cpl-vazir-font',
            'https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&display=swap',
            [],
            '1.0'
        );
    }
}
add_action( 'wp_enqueue_scripts', 'cpl_enqueue_scripts' );


/**
 * ثبت شورت‌کد اصلی پلاگین
 */
function cpl_register_shortcode() {
    add_shortcode( 'crypto_price_list', 'cpl_render_widget_html' );
}
add_action( 'init', 'cpl_register_shortcode' );

/**
 * تابعی که کدهای HTML و JavaScript ویجت را رندر می‌کند.
 */
function cpl_render_widget_html() {

    $crypto_data = cpl_get_crypto_data();

    ob_start();
    ?>

    <!-- شروع کدهای ویجت -->
    <style>
        .crypto-container-elementor { font-family: 'Vazirmatn', sans-serif; direction: rtl; background-color: #ffffff; border-radius: 0.75rem; padding: 1.5rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); max-width: 80rem; margin-left: auto; margin-right: auto; }
        .crypto-container-elementor .loading-row td { text-align: center; padding: 2rem; color: #6b7280; }
        .crypto-container-elementor th[data-sort-key] { cursor: pointer; user-select: none; }
        .crypto-container-elementor input:focus { outline: none; box-shadow: 0 0 0 2px #3b82f6; }
        .crypto-container-elementor .custom-select-button:focus { outline: none; box-shadow: 0 0 0 2px #3b82f6; }
        .crypto-container-elementor .custom-select-options { transition: opacity 0.2s ease-out, transform 0.2s ease-out; }
        .crypto-container-elementor .font-numeric { font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji"; }
    </style>

    <div class="crypto-container-elementor">
        <!-- Header with Search and Category Filter -->
        <div class="flex flex-col md:flex-row justify-between items-center mb-4 gap-4">
            <div class="w-full md:w-auto flex-grow">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="w-5 h-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </span>
                    <input type="text" id="search-input-elementor" placeholder="جستجو..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            <div class="w-full md:w-auto relative" id="custom-select-container">
                <button id="custom-select-button" type="button" class="custom-select-button w-full md:w-56 flex items-center justify-between border border-gray-300 rounded-lg px-4 py-2 bg-white">
                    <span id="selected-category-text">بر اساس حجم بازار</span>
                    <svg id="custom-select-chevron" class="w-5 h-5 text-gray-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                </button>
                <div id="custom-select-options" class="custom-select-options absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden opacity-0 transform scale-95"></div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead>
                    <tr class="border-b border-gray-200">
                        <th class="p-4 text-sm font-medium text-gray-500" data-sort-key="market_cap_rank"><div class="flex items-center">#<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg></div></th>
                        <th class="p-4 text-sm font-medium text-gray-500" data-sort-key="name"><div class="flex items-center">دارایی<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg></div></th>
                        <th class="p-4 text-sm font-medium text-gray-500" data-sort-key="current_price"><div class="flex items-center">قیمت<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg></div></th>
                        <th class="p-4 text-sm font-medium text-gray-500 hidden md:table-cell">نمودار</th>
                        <th class="p-4 text-sm font-medium text-gray-500 hidden md:table-cell" data-sort-key="price_change_percentage_24h"><div class="flex items-center">تغییرات 24H<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg></div></th>
                        <th class="p-4 text-sm font-medium text-gray-500 hidden md:table-cell" data-sort-key="market_cap"><div class="flex items-center">ارزش بازار<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg></div></th>
                        <th class="p-4 text-sm font-medium text-gray-500 hidden md:table-cell" data-sort-key="total_volume"><div class="flex items-center">حجم 24H<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg></div></th>
                    </tr>
                </thead>
                <tbody id="crypto-table-body-elementor">
                    <?php if ( is_wp_error( $crypto_data ) || empty($crypto_data) ) : ?>
                        <tr class="loading-row"><td colspan="7">خطا در دریافت اطلاعات. لطفاً لحظاتی بعد دوباره تلاش کنید.</td></tr>
                    <?php else : ?>
                        <?php foreach ( $crypto_data as $crypto ) :
                            $change = $crypto['price_change_percentage_24h'] ?? 0;
                            $changeColor = $change > 0 ? 'text-green-500' : ($change < 0 ? 'text-red-500' : 'text-gray-500');
                            $changeIcon = $change > 0 ? '<svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>' : ($change < 0 ? '<svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>' : '');

                            $words = explode(' ', $crypto['name']);
                            $displayName = count($words) > 1 ? implode('', array_map(function($word) { return mb_substr($word, 0, 1); }, $words)) : $crypto['name'];

                            // ایجاد لینک داینامیک برای هر ارز
                            $coin_url = home_url( '/cryptocurrency/' . $crypto['id'] );

                            // Bug Fix: Dynamically set precision for price formatting to avoid rounding low-value coins to $0.00.
                            // Prices below $1 are formatted with 6 decimal places, otherwise 2.
                            $price = $crypto['current_price'] ?? 0;
                            $price_decimals = ($price > 0 && $price < 1) ? 6 : 2;
                        ?>
                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                            <td class="p-4 font-medium text-gray-500 font-numeric"><?php echo htmlspecialchars($crypto['market_cap_rank'] ?? 'N/A'); ?></td>
                            <td class="p-4">
                                <a href="<?php echo esc_url( $coin_url ); ?>" class="flex items-center text-gray-800 hover:text-blue-600 transition-colors">
                                    <img src="<?php echo esc_url($crypto['image']); ?>" alt="<?php echo esc_attr($crypto['name']); ?>" class="w-8 h-8 ml-4 rounded-full" onerror="this.src='https://placehold.co/32x32/E2E8F0/A0AEC0?text=ICON'">
                                    <div>
                                        <div class="font-bold"><?php echo htmlspecialchars($displayName); ?></div>
                                        <div class="text-sm text-gray-500 font-numeric"><?php echo htmlspecialchars(strtoupper($crypto['symbol'])); ?></div>
                                    </div>
                                </a>
                            </td>
                            <td class="p-4 font-medium text-gray-800 font-numeric">$<?php echo number_format($price, $price_decimals, '.', ','); ?></td>
                            <td class="p-4 hidden md:table-cell"><!-- Sparkline will be generated by JS --></td>
                            <td class="p-4 hidden md:table-cell">
                                <div class="flex items-center <?php echo esc_attr($changeColor); ?> font-medium font-numeric">
                                    <?php echo $changeIcon; ?> <span class="mr-1"><?php echo number_format(abs($change), 2); ?>%</span>
                                </div>
                            </td>
                            <td class="p-4 hidden md:table-cell font-medium text-gray-800 font-numeric">$<?php echo number_format($crypto['market_cap'] ?? 0, 0, '.', ','); ?></td>
                            <td class="p-4 hidden md:table-cell font-medium text-gray-800 font-numeric">$<?php echo number_format($crypto['total_volume'] ?? 0, 0, '.', ','); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (function() {
            const container = document.querySelector('.crypto-container-elementor');
            if (!container) return;

            // Initial data is passed from PHP to JavaScript
            let cryptoCache = <?php echo is_wp_error($crypto_data) ? '[]' : json_encode($crypto_data); ?>;

            const tableBody = container.querySelector('#crypto-table-body-elementor');
            const searchInput = container.querySelector('#search-input-elementor');
            const selectContainer = container.querySelector('#custom-select-container');
            const selectButton = container.querySelector('#custom-select-button');
            const selectedCategoryText = container.querySelector('#selected-category-text');
            const selectOptions = container.querySelector('#custom-select-options');
            const selectChevron = container.querySelector('#custom-select-chevron');
            let currentSort = { key: 'market_cap_rank', direction: 'asc' };
            let searchTerm = '';

            const mainCategories = [
                { id: 'all', name: 'بر اساس حجم بازار' },
                { id: 'smart-contract-platform', name: 'قرارداد هوشمند' },
                { id: 'decentralized-finance-defi', name: 'دیفای (DeFi)' },
                { id: 'stablecoins', name: 'استیبل کوین' },
                { id: 'gaming', name: 'گیمینگ (GameFi)' },
                { id: 'meme-token', name: 'میم کوین' },
                { id: 'layer-1', name: 'لایه ۱' },
                { id: 'layer-2', name: 'لایه ۲' },
                { id: 'non-fungible-tokens-nft', name: 'ان‌اف‌تی (NFT)' },
                { id: 'artificial-intelligence-big-data', name: 'هوش مصنوعی' }
            ];

            function generateSparkline(data) {
                if (!data || data.length === 0) return 'M0 20 L100 20';
                const max = Math.max(...data);
                const min = Math.min(...data);
                const range = max - min;
                if (range === 0) return 'M0 20 L100 20';
                const points = data.map((d, i) => {
                    const x = (i / (data.length - 1)) * 100;
                    const y = 40 - ((d - min) / range) * 35;
                    return `${x},${y}`;
                });
                return `M ${points.join(' L ')}`;
            }

            function renderSparklines() {
                const rows = tableBody.querySelectorAll('tr');
                if (!cryptoCache || cryptoCache.length === 0) return;

                rows.forEach((row) => {
                    const rankText = row.querySelector('td:first-child')?.textContent;
                    if (!rankText) return;

                    const crypto = cryptoCache.find(c => c.market_cap_rank == rankText.trim());

                    if (crypto && crypto.sparkline_in_7d && crypto.sparkline_in_7d.price) {
                        const sparklineCell = row.querySelector('td:nth-child(4)');
                        if (sparklineCell) {
                             const change = crypto.price_change_percentage_24h;
                             const chartColor = change >= 0 ? '#10B981' : '#EF4444';
                             const chartPath = generateSparkline(crypto.sparkline_in_7d.price);
                             sparklineCell.innerHTML = `<svg width="100" height="40" viewBox="0 0 100 40"><path d="${chartPath}" stroke="${chartColor}" stroke-width="2" fill="none" /></svg>`;
                        }
                    }
                });
            }

            function abbreviateName(name) {
                const words = name.split(' ');
                if (words.length > 1) { return words.map(word => word.charAt(0)).join(''); }
                return name;
            }

            function renderTable(data) {
                tableBody.innerHTML = '';
                if (data.length === 0) {
                     tableBody.innerHTML = `<tr class="loading-row"><td colspan="7">نتیجه‌ای یافت نشد.</td></tr>`;
                    return;
                }
                data.forEach(crypto => {
                    const row = document.createElement('tr');
                    row.className = 'border-b border-gray-100 hover:bg-gray-50';
                    const change = crypto.price_change_percentage_24h;
                    const changeColor = change > 0 ? 'text-green-500' : change < 0 ? 'text-red-500' : 'text-gray-500';
                    const changeIcon = change > 0 ? `<svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>` : change < 0 ? `<svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>` : '';
                    const chartPath = generateSparkline(crypto.sparkline_in_7d?.price || []);
                    const chartColor = change >= 0 ? '#10B981' : '#EF4444';
                    const displayName = abbreviateName(crypto.name);
                    const coinUrl = `<?php echo home_url('/cryptocurrency/'); ?>${crypto.id}`;

                    // Consistent Price Formatting Logic
                    const price = crypto.current_price || 0;
                    const price_decimals = (price > 0 && price < 1) ? 6 : 2;
                    const formattedPrice = price.toLocaleString('en-US', {
                        minimumFractionDigits: price_decimals,
                        maximumFractionDigits: price_decimals
                    });

                    row.innerHTML = `
                        <td class="p-4 font-medium text-gray-500 font-numeric">${crypto.market_cap_rank || 'N/A'}</td>
                        <td class="p-4">
                            <a href="${coinUrl}" class="flex items-center text-gray-800 hover:text-blue-600 transition-colors">
                                <img src="${crypto.image}" alt="${crypto.name}" class="w-8 h-8 ml-4 rounded-full" onerror="this.src='https://placehold.co/32x32/E2E8F0/A0AEC0?text=ICON'">
                                <div>
                                    <div class="font-bold">${displayName}</div>
                                    <div class="text-sm text-gray-500 font-numeric">${crypto.symbol.toUpperCase()}</div>
                                </div>
                            </a>
                        </td>
                        <td class="p-4 font-medium text-gray-800 font-numeric">$${formattedPrice}</td>
                        <td class="p-4 hidden md:table-cell"><svg width="100" height="40" viewBox="0 0 100 40"><path d="${chartPath}" stroke="${chartColor}" stroke-width="2" fill="none" /></svg></td>
                        <td class="p-4 hidden md:table-cell"><div class="flex items-center ${changeColor} font-medium font-numeric">${changeIcon} <span class="mr-1">${Math.abs(change || 0).toFixed(2)}%</span></div></td>
                        <td class="p-4 hidden md:table-cell font-medium text-gray-800 font-numeric">$${(crypto.market_cap || 0).toLocaleString('en-US')}</td>
                        <td class="p-4 hidden md:table-cell font-medium text-gray-800 font-numeric">$${(crypto.total_volume || 0).toLocaleString('en-US')}</td>
                    `;
                    tableBody.appendChild(row);
                });
            }

            function updateSortIcons() {
                container.querySelectorAll('th[data-sort-key]').forEach(header => {
                    const icon = header.querySelector('svg');
                    const key = header.dataset.sortKey;
                    icon.classList.remove('text-gray-800'); icon.classList.add('text-gray-400');
                    if (key === currentSort.key) {
                        icon.classList.add('text-gray-800');
                        icon.innerHTML = currentSort.direction === 'asc' ? `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />` : `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />`;
                    } else {
                        icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />`;
                    }
                });
            }

            function applyFiltersAndSort() {
                 let data = [...cryptoCache];
                if (searchTerm) {
                    const lowercasedTerm = searchTerm.toLowerCase();
                    data = data.filter(coin => coin.name.toLowerCase().includes(lowercasedTerm) || coin.symbol.toLowerCase().includes(lowercasedTerm));
                }
                const { key, direction } = currentSort;
                data.sort((a, b) => {
                    const valA = a[key]; const valB = b[key];
                    if (valA == null) return 1; if (valB == null) return -1;
                    if (typeof valA === 'string') return direction === 'asc' ? valA.localeCompare(valB) : valB.localeCompare(valA);
                    return direction === 'asc' ? valA - valB : valB - valA;
                });
                renderTable(data);
                updateSortIcons();
            }

            async function fetchCategoryData(categoryId = 'all') {
                tableBody.innerHTML = `<tr class="loading-row"><td colspan="7">در حال بارگذاری داده‌های دسته بندی...</td></tr>`;
                let url = `<?php echo admin_url('admin-ajax.php'); ?>?action=cpl_fetch_category&category_id=${categoryId}`;

                try {
                    const response = await fetch(url);
                    if (!response.ok) throw new Error(`API call failed: ${response.status}`);
                    const data = await response.json();
                    if(data.success) {
                        cryptoCache = data.data;
                        applyFiltersAndSort();
                    } else {
                        throw new Error(data.data.message || 'Error fetching category data.');
                    }
                } catch (error) {
                    tableBody.innerHTML = `<tr class="loading-row"><td colspan="7">خطا در بارگذاری داده‌ها.</td></tr>`;
                    console.error(error);
                }
            }

            function populateCategories() {
                selectOptions.innerHTML = '';
                mainCategories.forEach(cat => {
                    const item = document.createElement('div');
                    item.textContent = cat.name;
                    item.dataset.value = cat.id;
                    item.className = 'px-4 py-2 cursor-pointer hover:bg-gray-100';
                    item.addEventListener('click', () => {
                        selectedCategoryText.textContent = cat.name;
                        toggleSelect();
                        fetchCategoryData(cat.id);
                    });
                    selectOptions.appendChild(item);
                });
            }

            function toggleSelect() {
                const isOpen = !selectOptions.classList.contains('hidden');
                if (isOpen) {
                    selectOptions.classList.add('opacity-0', 'scale-95');
                    selectChevron.classList.remove('rotate-180');
                    setTimeout(() => selectOptions.classList.add('hidden'), 200);
                } else {
                    selectOptions.classList.remove('hidden');
                    setTimeout(() => {
                        selectOptions.classList.remove('opacity-0', 'scale-95');
                        selectChevron.classList.add('rotate-180');
                    }, 10);
                }
            }

            // Initial setup
            renderSparklines();
            updateSortIcons();
            populateCategories();

            // Event Listeners
            searchInput.addEventListener('input', () => {
                searchTerm = searchInput.value;
                applyFiltersAndSort();
            });

            container.querySelectorAll('th[data-sort-key]').forEach(header => {
                header.addEventListener('click', () => {
                    const key = header.dataset.sortKey;
                    if (currentSort.key === key) {
                        currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
                    } else {
                        currentSort.key = key;
                        currentSort.direction = (key === 'name' || key === 'market_cap_rank') ? 'asc' : 'desc';
                    }
                    applyFiltersAndSort();
                });
            });

            selectButton.addEventListener('click', toggleSelect);
            document.addEventListener('click', (event) => {
                if (!selectContainer.contains(event.target)) {
                     if (!selectOptions.classList.contains('hidden')) {
                        toggleSelect();
                    }
                }
            });

        })();
    </script>

    <?php
    return ob_get_clean();
}


/**
 * ایجاد یک endpoint برای AJAX تا دسته‌بندی‌ها را به صورت داینامیک لود کنیم
 */
function cpl_fetch_category_data_ajax() {
    $category_id = isset($_GET['category_id']) ? sanitize_text_field($_GET['category_id']) : 'all';
    $data = cpl_get_crypto_data($category_id);

    if (is_wp_error($data)) {
        wp_send_json_error(['message' => $data->get_error_message()]);
    } else {
        wp_send_json_success($data);
    }
}
add_action('wp_ajax_cpl_fetch_category', 'cpl_fetch_category_data_ajax');
add_action('wp_ajax_nopriv_cpl_fetch_category', 'cpl_fetch_category_data_ajax');