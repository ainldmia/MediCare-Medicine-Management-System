 // RECEIPT MANAGEMENT — FRONTEND ONLY

document.addEventListener('DOMContentLoaded', function () {

    // ========================================
    // DOM ELEMENTS
    // ========================================

    const searchInput = document.getElementById('searchInput');
    const receiptDate = document.getElementById('receiptDate');
    const selectedDate = document.getElementById('selectedDate');
    const dateTime = document.getElementById('dateTime');

    const transactionItems = Array.from(
        document.querySelectorAll('.transaction-item')
    );

    const receiptDocuments = document.querySelectorAll('.receipt-document');
    const filters = document.querySelectorAll('.receipt-filters a');
    const emptyState = document.getElementById('emptyState');
    const emptyReceipt = document.getElementById('emptyReceipt');

    const allCount = document.getElementById('allCount');
    const memberCount = document.getElementById('memberCount');
    const walkinCount = document.getElementById('walkinCount');
    const staffCount = document.getElementById('staffCount');
    const totalCount = document.getElementById('totalCount');

    const paginationInfo = document.getElementById('paginationInfo');
    const currentPageElement = document.getElementById('currentPage');
    const prevPage = document.getElementById('prevPage');
    const nextPage = document.getElementById('nextPage');

    // ========================================
    // STATE MANAGEMENT
    // ========================================

    const pageSize = 4;
    let currentPage = 1;
    let currentFilter = 'all';
    let selectedReceipt = '';

    // ========================================
    // DATE AND TIME
    // ========================================

    const now = new Date();

    receiptDate.value = [
        now.getFullYear(),
        String(now.getMonth() + 1).padStart(2, '0'),
        String(now.getDate()).padStart(2, '0')
    ].join('-');

    function updateSelectedDate() {

        selectedDate.textContent = receiptDate.value
            ? new Date(receiptDate.value + 'T00:00:00')
                .toLocaleDateString('en-GB', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric'
                })
            : 'All dates';

    }

    function updateDateTime() {
        if (!dateTime) return;
        const now = new Date();
        const date = now.toLocaleDateString('en-GB', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });

        const time = now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });

        dateTime.textContent = `${date}, ${time}`;

    }

    // ========================================
    // FILTERING
    // ========================================

    function getDailyItems() {
        const date = receiptDate.value;
        return transactionItems.filter(item =>
            !date || item.dataset.date === date
        );

    }

    function matchesCategory(item, filter) {
        const category = (item.dataset.category || '').toLowerCase();
        const pricing = (item.dataset.pricing || '').toLowerCase();

        switch (filter) {

            case 'member':
                return category === 'member';

            case 'walkin':
                return category === 'walk-in';

            case 'staff':
                return pricing === 'staff';

            default:
                return true;

        }

    }

    function updateFilterCounts(dailyItems) {

        allCount.textContent = dailyItems.length;

        memberCount.textContent = dailyItems.filter(item =>
            matchesCategory(item, 'member')
        ).length;

        walkinCount.textContent = dailyItems.filter(item =>
            matchesCategory(item, 'walkin')
        ).length;

        staffCount.textContent = dailyItems.filter(item =>
            matchesCategory(item, 'staff')
        ).length;

    }

    function getFilteredItems(dailyItems = getDailyItems()) {

        const keyword = searchInput.value.toLowerCase().trim();

        return dailyItems.filter(item => {

            const receipt = (item.dataset.receipt || '').toLowerCase();
            const customer = (item.dataset.customer || '').toLowerCase();

            const matchesSearch =
                receipt.includes(keyword) ||
                customer.includes(keyword);

            return matchesSearch &&
                matchesCategory(item, currentFilter);

        });

    }

    // ========================================
    // RECEIPT PREVIEW
    // ========================================

    function showReceipt(receiptNumber) {

        receiptDocuments.forEach(receipt => {
            receipt.style.display = 'none';
        });

        const receipt = receiptNumber
            ? document.getElementById('receipt-' + receiptNumber)
            : null;

        if (receipt) {
            receipt.style.display = 'block';
            emptyReceipt.style.display = 'none';
            selectedReceipt = receiptNumber;

        } else {
            emptyReceipt.style.display = 'block';
            selectedReceipt = '';

        }

    }

    function selectTransaction(item) {
        transactionItems.forEach(transaction => {
            transaction.classList.toggle(
                'selected',
                transaction === item
            );

        });

        showReceipt(item.dataset.receipt);

    }

    // ========================================
    // PAGINATION
    // ========================================

    function getTotalPages(total) {
        return Math.max(1, Math.ceil(total / pageSize));

    }

    function resetPagination() {
        currentPage = 1;
        updateDisplay();

    }

    // ========================================
    // UPDATE TRANSACTION DISPLAY
    // ========================================

    function updateDisplay() {
        const dailyItems = getDailyItems();
        updateFilterCounts(dailyItems);
        const filteredItems = getFilteredItems(dailyItems);
        const total = filteredItems.length;
        const totalPages = getTotalPages(total);
        currentPage = Math.min(currentPage, totalPages);
        const start = (currentPage - 1) * pageSize;
        const end = Math.min(start + pageSize, total);
        const visibleItems = filteredItems.slice(start, end);
        const visibleSet = new Set(visibleItems);
        transactionItems.forEach(item => {

            item.style.display = visibleSet.has(item)
                ? 'block'
                : 'none';

        });

        // Empty state
        emptyState.style.display = total === 0
            ? 'block'
            : 'none';

        // Total records
        totalCount.textContent = total;

        // Pagination information
        paginationInfo.textContent = total === 0
            ? 'Showing 0 records'
            : `Showing ${start + 1}-${end} of ${total} records`;

        currentPageElement.textContent = currentPage;

        prevPage.classList.toggle(
            'disabled',
            currentPage <= 1
        );

        nextPage.classList.toggle(
            'disabled',
            currentPage >= totalPages
        );

        // Maintain selected receipt
        const selectedVisible = visibleItems.find(item =>
            item.dataset.receipt === selectedReceipt
        );

        if (visibleItems.length === 0) {

            transactionItems.forEach(item => {
                item.classList.remove('selected');
            });

            showReceipt('');

        } else if (!selectedVisible) {
            selectTransaction(visibleItems[0]);

        }

    }

    // ========================================
    // TRANSACTION SELECTION
    // ========================================

    transactionItems.forEach(item => {
        item.addEventListener('click', function (event) {
            event.preventDefault();
            selectTransaction(item);
        });

    });

    // ========================================
    // SEARCH AND DATE FILTER
    // ========================================

    searchInput.addEventListener('input', resetPagination);
    receiptDate.addEventListener('change', function () {
        updateSelectedDate();
        resetPagination();
    });


    // ========================================
    // CATEGORY FILTER
    // ========================================

    filters.forEach(filter => {

        filter.addEventListener('click', function (event) {
            event.preventDefault();
            filters.forEach(item => {
                item.classList.toggle('active', item === filter);
            });

            currentFilter = filter.dataset.filter;
            resetPagination();

        });

    });

    // ========================================
    // PAGINATION EVENTS
    // ========================================

    prevPage.addEventListener('click', function (event) {
        event.preventDefault();

        if (currentPage > 1) {
            currentPage--;
            updateDisplay();

        }

    });

    nextPage.addEventListener('click', function (event) {

        event.preventDefault();
        const totalPages = getTotalPages(
            getFilteredItems().length
        );

        if (currentPage < totalPages) {
            currentPage++;
            updateDisplay();

        }

    });

    // ========================================
    // DOWNLOAD / PRINT RECEIPT
    // ========================================

    window.downloadReceipt = function () {

        const receipt = selectedReceipt
            ? document.getElementById('receipt-' + selectedReceipt)
            : null;

        if (!receipt) {
            alert('Please select a receipt first.');
            return;
        }

        window.print();

    };

    // ========================================
    // INITIALIZATION
    // ========================================

    updateDateTime();
    setInterval(updateDateTime, 1000);
    updateSelectedDate();
    updateDisplay();

    if (window.lucide) {
        lucide.createIcons();
    }

});
