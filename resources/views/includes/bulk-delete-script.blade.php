<script nonce="{{ $cspNonce ?? '' }}">
    function initBulkSelectDataTable(tableSelector, options = {}) {
        const $table = $(tableSelector);
        const hasSelectCol = $table.find('thead th.bulk-select-col').length > 0;

        const baseConfig = {
            columnDefs: hasSelectCol
                ? [{ orderable: false, searchable: false, targets: [0, -1] }]
                : [{ orderable: false, searchable: false, targets: [-1] }]
        };

        const table = $table.DataTable($.extend(true, {}, baseConfig, options));

        if (!hasSelectCol) {
            return table;
        }

        const selectedIds = new Set();
        const $selectAll = $('#selectAll');
        const $bulkBar = $('#bulkActionBar');
        const $selectedCount = $('#selectedCount');
        const $bulkDeleteTrigger = $('#bulkDeleteTrigger');
        const $bulkClearBtn = $('#bulkClearBtn');
        const $modalCount = $('#bulkDeleteModalCount');
        const $bulkDeleteInputs = $('#bulkDeleteInputs');

        function syncVisibleCheckboxes() {
            const pageNodes = table.rows({ page: 'current' }).nodes();
            let totalEnabled = 0;
            let checkedEnabled = 0;

            $(pageNodes).find('.row-checkbox').each(function() {
                const $cb = $(this);
                if ($cb.prop('disabled')) {
                    return;
                }
                totalEnabled++;
                const isChecked = selectedIds.has(String($cb.val()));
                $cb.prop('checked', isChecked);
                if (isChecked) {
                    checkedEnabled++;
                }
            });

            $selectAll.prop('disabled', totalEnabled === 0);
            $selectAll.prop('checked', totalEnabled > 0 && checkedEnabled === totalEnabled);
            $selectAll.prop('indeterminate', checkedEnabled > 0 && checkedEnabled < totalEnabled);
        }

        function syncBulkBar() {
            const count = selectedIds.size;
            $selectedCount.text(count);
            $modalCount.text(count);
            if (count > 0) {
                $bulkBar.removeClass('d-none').addClass('d-flex');
            } else {
                $bulkBar.addClass('d-none').removeClass('d-flex');
            }
        }

        $table.on('change', '.row-checkbox', function() {
            const id = String($(this).val());
            if ($(this).is(':checked')) {
                selectedIds.add(id);
            } else {
                selectedIds.delete(id);
            }
            syncVisibleCheckboxes();
            syncBulkBar();
        });

        $selectAll.on('change', function() {
            const checkAll = $(this).is(':checked');
            const pageNodes = table.rows({ page: 'current' }).nodes();

            $(pageNodes).find('.row-checkbox:not(:disabled)').each(function() {
                const id = String($(this).val());
                if (checkAll) {
                    selectedIds.add(id);
                } else {
                    selectedIds.delete(id);
                }
            });

            syncVisibleCheckboxes();
            syncBulkBar();
        });

        $bulkClearBtn.on('click', function() {
            selectedIds.clear();
            syncVisibleCheckboxes();
            syncBulkBar();
        });

        $bulkDeleteTrigger.on('click', function() {
            $bulkDeleteInputs.empty();
            selectedIds.forEach(function(id) {
                $bulkDeleteInputs.append(
                    $('<input>', { type: 'hidden', name: 'ids[]', value: id })
                );
            });
        });

        table.on('draw.dt', function() {
            syncVisibleCheckboxes();
        });

        syncVisibleCheckboxes();
        syncBulkBar();

        return table;
    }
</script>
