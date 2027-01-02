document.addEventListener('DOMContentLoaded', function () {

    const search = document.getElementById('searchCategory');
    const filter = document.getElementById('filterType');
    const table = document.getElementById('categoryRows');

    function filterCategories() {

        const keyword = search.value.toLowerCase().trim();
        const type = filter.value;

        const rows = table.querySelectorAll('tr[data-type]');

        rows.forEach(function (row) {

            const name = row.dataset.name.toLowerCase();
            const categoryType = row.dataset.type;

            const matchName = name.includes(keyword);
            const matchType = type === '' || categoryType === type;

            row.hidden = !(matchName && matchType);

        });
    }

    search.addEventListener('input', filterCategories);
    filter.addEventListener('change', filterCategories);

});