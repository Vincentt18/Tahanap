<dialog data-confirm-dialog role="alertdialog" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-text" class="dialog-card">
    <form method="dialog" class="p-5 sm:p-6">
        <h2 id="confirm-dialog-title" data-confirm-title class="break-words text-lg font-bold leading-snug text-brand"></h2>
        <p id="confirm-dialog-text" data-confirm-text class="mt-2 break-words leading-6"></p>
        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <button type="submit" value="no" data-confirm-back autofocus class="btn btn-secondary whitespace-nowrap max-sm:flex-1">{{ __('Go back') }}</button>
            <button type="submit" value="yes" data-confirm-accept data-ok-label="{{ __('OK') }}" class="btn whitespace-nowrap max-sm:flex-1"></button>
        </div>
    </form>
</dialog>
