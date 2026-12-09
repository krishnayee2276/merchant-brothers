    </main><!-- /main -->

    <footer class="bg-white border-t border-gray-100 px-6 py-3 text-xs text-gray-400 text-center">
        &copy; <?= date('Y') ?> Merchant Brothers Admin Panel &mdash; All rights reserved.
    </footer>

</div><!-- /#main-content -->
</div><!-- /.flex.min-h-screen -->

<!-- ── In-App Toast Container ─────────────────────────────── -->
<div id="mb-toast-container"
     aria-live="polite"
     aria-atomic="false"
     class="fixed top-4 right-4 sm:top-5 sm:right-6 z-[80] flex flex-col gap-3 w-[calc(100vw-2rem)] sm:w-96 pointer-events-none"></div>

<!-- ── Reusable Branded Confirmation Modal ────────────────── -->
<div id="mb-confirm-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="mb-confirm-title"
     aria-describedby="mb-confirm-message"
     class="hidden fixed inset-0 z-[90] items-center justify-center p-4 bg-black/50 backdrop-blur-[2px]">
    <div id="mb-confirm-dialog"
         class="bg-white rounded-2xl shadow-2xl border border-gray-100 max-w-md w-full overflow-hidden transform transition-all">
        <div class="p-6">
            <div class="flex items-start gap-4">
                <div id="mb-confirm-icon-wrap"
                     class="w-11 h-11 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                    <i id="mb-confirm-icon" class="fa-solid fa-triangle-exclamation text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 id="mb-confirm-title" class="text-lg font-bold text-gray-900">Confirm Action</h3>
                    <p id="mb-confirm-message" class="text-sm text-gray-600 mt-1.5 leading-relaxed">
                        Are you sure you want to proceed?
                    </p>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-6 py-4 border-t border-gray-100 flex items-center justify-end gap-3">
            <button type="button"
                    id="mb-confirm-cancel"
                    class="px-4 py-2.5 rounded-xl text-sm font-semibold text-gray-700 bg-white border border-gray-200 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-300 transition-colors">
                Cancel
            </button>
            <button type="button"
                    id="mb-confirm-submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400 disabled:opacity-60 disabled:cursor-not-allowed transition-colors shadow-sm">
                <i id="mb-confirm-spinner" class="fa-solid fa-circle-notch fa-spin hidden text-xs"></i>
                <span id="mb-confirm-label">Confirm</span>
            </button>
        </div>
    </div>
</div>

<!-- Admin JS -->
<script src="/merchant-brothers/admin/assets/js/admin.js"></script>
</body>
</html>
