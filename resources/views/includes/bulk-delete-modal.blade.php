<div class="modal fade" id="bulkDeleteModal" tabindex="-1" role="dialog" aria-labelledby="bulkDeleteModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bulkDeleteModalLabel">{{ __('app.actions.confirm_bulk_title') }}</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                {!! __('app.actions.confirm_bulk_body', [
                    'count' => '<strong id="bulkDeleteModalCount">0</strong>',
                    'entity' => e($entityLabel ?? 'item(s)'),
                ]) !!}
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">{{ __('app.topbar.cancel') }}</button>
                <form id="bulkDeleteForm" action="{{ $action }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <div id="bulkDeleteInputs"></div>
                    <button type="submit" class="btn btn-danger">{{ __('app.actions.delete_selected') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
