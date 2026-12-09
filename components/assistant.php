<?php
/**
 * components/assistant.php – MB Assistant Floating Chatbot Widget (Upgraded)
 * Intelligent B2B Sales & Customer Support Assistant for Merchant Brothers
 */
?>
<!-- ══════════════════════════════════════════════
     MB ASSISTANT FLOATING LAUNCHER & PANEL
     ══════════════════════════════════════════════ -->
<div id="mb-assistant-root">

    <!-- Floating Launcher Button -->
    <button id="mb-assistant-trigger"
            type="button"
            aria-label="Open MB Assistant"
            class="fixed z-45 flex items-center gap-2.5 bg-[#0E342D] text-white px-4 py-3 rounded-full shadow-[0_10px_30px_rgba(0,0,0,0.35)] border border-brand-yellow/40 hover:border-brand-yellow hover:scale-105 transition-all duration-300 group cursor-pointer focus:outline-none"
            style="bottom: 85px; right: 20px;">
        <div class="relative w-7 h-7 rounded-full bg-brand-yellow flex items-center justify-center text-[#0E342D] shrink-0 font-bold text-xs">
            <i class="fa-solid fa-robot text-sm transition-transform duration-300 group-hover:rotate-12"></i>
            <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-green-400 border-2 border-[#0E342D] rounded-full"></span>
        </div>
        <span class="font-nav font-semibold text-xs text-white tracking-wide pr-1 hidden sm:inline-block">
            MB Assistant
        </span>
    </button>

    <!-- Responsive Chat Panel -->
    <div id="mb-assistant-panel"
         class="fixed z-50 hidden flex-col bg-[#0B2923] text-white rounded-3xl shadow-[0_25px_60px_rgba(0,0,0,0.6)] border border-brand-yellow/30 overflow-hidden transition-all duration-300"
         style="bottom: 16px; right: 12px; width: calc(100vw - 24px); max-width: 420px; height: 590px; max-height: calc(100vh - 90px);">

        <!-- Panel Header -->
        <div class="bg-[#0E342D] px-4 sm:px-5 py-3.5 border-b border-white/10 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="relative w-9 h-9 rounded-full bg-brand-yellow/20 border border-brand-yellow/50 flex items-center justify-center text-brand-yellow shrink-0">
                    <i class="fa-solid fa-robot text-base"></i>
                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-green-400 border-2 border-[#0E342D] rounded-full"></span>
                </div>
                <div class="min-w-0">
                    <h3 class="font-heading font-bold text-sm text-white leading-tight truncate">MB Assistant</h3>
                    <p class="text-[11px] text-brand-yellow/85 font-subheading flex items-center gap-1.5 mt-0.5 truncate">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-400 inline-block shrink-0"></span>
                        <span class="truncate">AI Sales &amp; Technical Support</span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button id="mb-assistant-reset"
                        type="button"
                        title="Start New Conversation"
                        aria-label="Start New Conversation"
                        class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/15 text-white/70 hover:text-white flex items-center justify-center transition-colors focus:outline-none cursor-pointer">
                    <i class="fa-solid fa-rotate-right text-xs"></i>
                </button>
                <button id="mb-assistant-close"
                        type="button"
                        aria-label="Close Chat"
                        class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/15 text-white/70 hover:text-white flex items-center justify-center transition-colors focus:outline-none cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>

        <!-- Messages Area -->
        <div id="mb-assistant-messages"
             class="flex-1 overflow-y-auto overscroll-contain p-3.5 sm:p-4 space-y-3.5 font-subheading text-xs text-white/90"
             style="scroll-behavior: smooth;">
            <!-- Dynamic Messages & Cards -->
        </div>

        <!-- Typing Indicator -->
        <div id="mb-assistant-typing" class="hidden px-5 py-2 text-[11px] text-brand-yellow/85 font-subheading italic flex items-center gap-2 border-t border-white/5 bg-[#09221D]">
            <i class="fa-solid fa-circle-notch fa-spin text-xs text-brand-yellow"></i>
            <span>MB Assistant is searching catalog...</span>
        </div>

        <!-- Input Form -->
        <form id="mb-assistant-form" class="p-3 bg-[#081F1A] border-t border-white/10 shrink-0">
            <div class="relative flex items-center w-full">
                <input id="mb-assistant-input"
                       type="text"
                       maxlength="500"
                       placeholder="Ask about products, part #, specs, quotes..."
                       autocomplete="off"
                       class="w-full bg-white text-gray-900 placeholder-gray-500 text-xs sm:text-sm pl-4 pr-12 py-3 rounded-full border-2 border-brand-yellow/60 focus:border-brand-yellow focus:ring-2 focus:ring-brand-yellow/30 focus:outline-none shadow-inner font-medium transition-all" />
                <button type="submit"
                        aria-label="Send Message"
                        title="Send Message"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-brand-yellow hover:bg-amber-400 text-[#0B2923] flex items-center justify-center transition-all shadow-md focus:outline-none cursor-pointer hover:scale-105 active:scale-95">
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                </button>
            </div>
        </form>

    </div>

</div>

<style>
#mb-assistant-messages::-webkit-scrollbar {
    width: 4px;
}
#mb-assistant-messages::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.1);
}
#mb-assistant-messages::-webkit-scrollbar-thumb {
    background: rgba(234, 179, 8, 0.3);
    border-radius: 4px;
}
#mb-assistant-messages::-webkit-scrollbar-thumb:hover {
    background: rgba(234, 179, 8, 0.6);
}
.chat-bubble-bot {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-top-left-radius: 4px;
}
.chat-bubble-user {
    background: #EAB308;
    color: #0E342D;
    border-top-right-radius: 4px;
}
</style>

<script>
(function(){
    var trigger   = document.getElementById('mb-assistant-trigger');
    var panel     = document.getElementById('mb-assistant-panel');
    var closeBtn  = document.getElementById('mb-assistant-close');
    var resetBtn  = document.getElementById('mb-assistant-reset');
    var messages  = document.getElementById('mb-assistant-messages');
    var form      = document.getElementById('mb-assistant-form');
    var input     = document.getElementById('mb-assistant-input');
    var typing    = document.getElementById('mb-assistant-typing');

    var lastContext = {};
    var initialized = false;
    var activeRequestController = null;

    function toggleChat(show) {
        if (show === undefined) {
            show = panel.classList.contains('hidden');
        }
        if (show) {
            panel.classList.remove('hidden');
            panel.classList.add('flex');
            trigger.classList.add('opacity-0', 'pointer-events-none');
            if (!initialized) {
                initWelcome();
                initialized = true;
            }
            setTimeout(function(){ if (input) input.focus(); }, 100);
        } else {
            panel.classList.add('hidden');
            panel.classList.remove('flex');
            trigger.classList.remove('opacity-0', 'pointer-events-none');
        }
    }

    if (trigger) trigger.addEventListener('click', function(){ toggleChat(true); });
    if (closeBtn) closeBtn.addEventListener('click', function(){ toggleChat(false); });
    if (resetBtn) {
        resetBtn.addEventListener('click', function(){
            lastContext = {};
            if (messages) messages.innerHTML = '';
            initWelcome();
            if (input) input.focus();
        });
    }

    function initWelcome() {
        sendPayload({ action: 'welcome' });
    }

    function appendUserMessage(text) {
        var div = document.createElement('div');
        div.className = 'flex justify-end mb-2';
        div.innerHTML = '<div class="chat-bubble-user px-4 py-2.5 rounded-2xl max-w-[85%] font-medium text-xs shadow-sm break-words">' + escapeHtml(text) + '</div>';
        messages.appendChild(div);
        scrollToBottom();
    }

    function renderProductCard(p, index, showIndexBadge) {
        var card = document.createElement('div');
        card.className = 'bg-[#0E342D]/95 border border-brand-yellow/30 p-3 rounded-2xl shadow-md space-y-2';

        var brandCat = [p.brand, p.category].filter(Boolean).join(' • ');
        var partBadge = p.part_number
            ? '<span class="inline-block bg-black/25 text-brand-yellow font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded border border-brand-yellow/25">Part #: ' + escapeHtml(p.part_number) + '</span>'
            : '';
        var modelBadge = (p.model && p.model !== p.part_number)
            ? '<span class="inline-block bg-white/10 text-white/85 font-mono text-[10px] px-1.5 py-0.5 rounded">Model: ' + escapeHtml(p.model) + '</span>'
            : '';

        var specHtml = '';
        if (p.specs && p.specs.length > 0) {
            var filteredSpecs = p.specs.filter(function(sp){
                return sp.label !== 'Brand' && sp.label !== 'Part #' && sp.label !== 'Model';
            }).slice(0, 3);
            if (filteredSpecs.length > 0) {
                specHtml = '<div class="flex flex-wrap gap-1 pt-0.5">';
                filteredSpecs.forEach(function(sp){
                    specHtml += '<span class="text-[10px] bg-white/5 border border-white/10 text-white/80 px-1.5 py-0.5 rounded">' +
                                '<strong class="text-brand-light font-semibold">' + escapeHtml(sp.label) + ':</strong> ' + escapeHtml(sp.value) +
                                '</span>';
                });
                specHtml += '</div>';
            }
        }

        var descHtml = p.description
            ? '<p class="text-[11px] text-white/75 line-clamp-2 leading-snug">' + escapeHtml(p.description) + '</p>'
            : '';

        var indexTag = showIndexBadge
            ? '<span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-brand-yellow text-[#0E342D] text-[10px] font-bold shrink-0">' + (index + 1) + '</span>'
            : '';

        card.innerHTML =
            '<div class="flex gap-2.5 items-start">' +
                '<img src="' + escapeHtml(p.image) + '" ' +
                     'alt="' + escapeHtml(p.name) + '" ' +
                     'onerror="this.src=\'/merchant-brothers/assets/images/placeholder.svg\'" ' +
                     'class="w-14 h-14 rounded-xl object-contain bg-white p-1 shrink-0">' +
                '<div class="flex-1 min-w-0">' +
                    '<div class="text-[10px] font-bold uppercase text-brand-yellow tracking-wide truncate">' + escapeHtml(brandCat) + '</div>' +
                    '<div class="flex items-start gap-1.5 mt-0.5">' +
                        indexTag +
                        '<div class="text-xs font-heading font-bold text-white leading-snug break-words">' + escapeHtml(p.name) + '</div>' +
                    '</div>' +
                    ((partBadge || modelBadge) ? '<div class="flex flex-wrap gap-1 mt-1.5">' + partBadge + modelBadge + '</div>' : '') +
                '</div>' +
            '</div>' +
            descHtml +
            specHtml +
            '<div class="flex flex-wrap gap-2 text-[11px] pt-1 border-t border-white/10">' +
                '<a href="' + escapeHtml(safeUrl(p.view_url)) + '" target="_blank" rel="noopener noreferrer" ' +
                   'class="flex-1 text-center px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold transition-colors whitespace-nowrap">View Product</a>' +
                '<a href="' + escapeHtml(safeUrl(p.quote_url)) + '" ' +
                   'class="flex-1 text-center px-3 py-1.5 rounded-xl bg-brand-yellow text-[#0E342D] font-bold hover:bg-white transition-colors whitespace-nowrap">Request Quote</a>' +
            '</div>';

        return card;
    }

    function renderComparisonBlock(comp) {
        var box = document.createElement('div');
        box.className = 'bg-[#0E342D] border border-brand-yellow/35 rounded-2xl p-3 space-y-2.5 shadow-md overflow-hidden';

        var prods = comp.products || [];
        var specRows = comp.spec_rows || [];

        var headerHtml = '<div class="text-[11px] font-heading font-bold text-brand-yellow uppercase tracking-wider flex items-center gap-1.5">' +
                         '<i class="fa-solid fa-code-compare text-xs"></i>' +
                         '<span>Side-by-Side Comparison (' + prods.length + ' Products)</span></div>';

        var cardsHtml = '<div class="grid grid-cols-1 gap-2">';
        prods.forEach(function(p, idx){
            cardsHtml +=
                '<div class="bg-white/5 border border-white/10 rounded-xl p-2.5 space-y-1.5">' +
                    '<div class="flex items-start gap-2">' +
                        '<span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-brand-yellow text-[#0E342D] text-[10px] font-bold shrink-0 mt-0.5">' + (idx + 1) + '</span>' +
                        '<img src="' + escapeHtml(safeUrl(p.image)) + '" alt="' + escapeHtml(p.name) + '" onerror="this.src=\'/merchant-brothers/assets/images/placeholder.svg\'" class="w-10 h-10 rounded-lg bg-white p-0.5 object-contain shrink-0">' +
                        '<div class="min-w-0 flex-1">' +
                            '<div class="text-xs font-heading font-bold text-white leading-snug break-words">' + escapeHtml(p.name) + '</div>' +
                            '<div class="text-[10px] text-brand-yellow/90 font-mono truncate">' + escapeHtml(p.part_number || p.model || '') + '</div>' +
                        '</div>' +
                    '</div>' +
                    (p.description ? '<p class="text-[11px] text-white/70 leading-snug">' + escapeHtml(p.description) + '</p>' : '') +
                    '<div class="flex gap-1.5 text-[10px] pt-1">' +
                        '<a href="' + escapeHtml(safeUrl(p.view_url)) + '" target="_blank" rel="noopener noreferrer" class="flex-1 text-center py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold transition-colors">View Product</a>' +
                        '<a href="' + escapeHtml(safeUrl(p.quote_url)) + '" class="flex-1 text-center py-1 rounded-lg bg-brand-yellow text-[#0E342D] font-bold hover:bg-white transition-colors">Request Quote</a>' +
                    '</div>' +
                '</div>';
        });
        cardsHtml += '</div>';

        var tableHtml = '';
        if (specRows.length > 0) {
            tableHtml = '<div class="overflow-x-auto rounded-xl border border-white/10 bg-black/20">' +
                        '<table class="w-full text-left border-collapse text-[10px]">' +
                        '<thead><tr class="border-b border-white/10 bg-white/5">' +
                        '<th class="py-1.5 px-2 text-brand-yellow font-semibold">Spec</th>';
            prods.forEach(function(p, idx){
                tableHtml += '<th class="py-1.5 px-2 text-white font-semibold">#' + (idx + 1) + '</th>';
            });
            tableHtml += '</tr></thead><tbody>';
            specRows.forEach(function(row){
                tableHtml += '<tr class="border-b border-white/5 last:border-0">' +
                             '<td class="py-1.5 px-2 text-brand-light font-semibold whitespace-nowrap">' + escapeHtml(row.label) + '</td>';
                (row.values || []).forEach(function(val){
                    tableHtml += '<td class="py-1.5 px-2 text-white/85 break-words">' + escapeHtml(val) + '</td>';
                });
                tableHtml += '</tr>';
            });
            tableHtml += '</tbody></table></div>';
        }

        box.innerHTML = headerHtml + tableHtml + cardsHtml;
        return box;
    }

    function appendBotMessage(data) {
        var wrap = document.createElement('div');
        wrap.className = 'flex flex-col gap-2 mb-3';

        var msgDiv = document.createElement('div');
        msgDiv.className = 'chat-bubble-bot p-3.5 rounded-2xl max-w-[94%] leading-relaxed break-words';
        msgDiv.innerHTML = formatMarkdown(data.message || '');
        wrap.appendChild(msgDiv);

        // Structured Comparison Matrix (when comparing 2 or 3 products)
        if (data.data && data.data.comparison && data.data.comparison.products && data.data.comparison.products.length >= 2) {
            wrap.appendChild(renderComparisonBlock(data.data.comparison));
        } else if (data.data && data.data.products && data.data.products.length > 0) {
            // Structured Product Result Cards
            var prodContainer = document.createElement('div');
            prodContainer.className = 'flex flex-col gap-2 mt-0.5';
            var showIdx = data.data.products.length > 1;
            data.data.products.forEach(function(p, idx){
                prodContainer.appendChild(renderProductCard(p, idx, showIdx));
            });
            wrap.appendChild(prodContainer);
        }

        // Category Cards
        if (data.data && data.data.categories && data.data.categories.length > 0) {
            var catContainer = document.createElement('div');
            catContainer.className = 'grid grid-cols-1 gap-1.5 mt-1';
            data.data.categories.forEach(function(c){
                var cCard = document.createElement('a');
                cCard.href = c.url;
                cCard.className = 'p-2.5 bg-white/5 hover:bg-brand-yellow/15 border border-white/10 rounded-xl transition-all text-xs font-medium text-white flex items-center justify-between gap-2';
                cCard.innerHTML = '<span class="truncate">' + escapeHtml(c.title) + '</span><i class="fa-solid fa-chevron-right text-[10px] text-brand-yellow shrink-0"></i>';
                catContainer.appendChild(cCard);
            });
            wrap.appendChild(catContainer);
        }

        // Catalog Downloads
        if (data.data && data.data.catalogs && data.data.catalogs.length > 0) {
            var catlContainer = document.createElement('div');
            catlContainer.className = 'flex flex-col gap-1.5 mt-1';
            data.data.catalogs.forEach(function(cat){
                var a = document.createElement('a');
                a.href = cat.url;
                a.target = '_blank';
                a.download = '';
                a.className = 'p-2.5 bg-brand-yellow/10 border border-brand-yellow/30 rounded-xl text-xs font-medium text-brand-yellow hover:bg-brand-yellow hover:text-brand-dark transition-all flex items-center gap-2';
                a.innerHTML = '<i class="fa-solid fa-file-pdf text-sm shrink-0"></i> <span>' + escapeHtml(cat.name) + '</span>';
                catlContainer.appendChild(a);
            });
            wrap.appendChild(catlContainer);
        }

        // Suggested Action Buttons
        if (data.suggested_actions && data.suggested_actions.length > 0) {
            var chipWrap = document.createElement('div');
            chipWrap.className = 'flex flex-wrap gap-1.5 mt-1.5';
            data.suggested_actions.forEach(function(act){
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'px-3 py-1.5 rounded-full bg-white/10 hover:bg-brand-yellow hover:text-[#0E342D] border border-white/15 text-[11px] font-medium transition-all cursor-pointer focus:outline-none text-left';
                btn.innerText = act.label;
                btn.addEventListener('click', function(){
                    if (act.url) {
                        var safe = safeUrl(act.url);
                        if (safe && safe !== '#') {
                            if (safe.indexOf('https://') === 0) {
                                window.open(safe, '_blank', 'noopener,noreferrer');
                            } else {
                                window.location.href = safe;
                            }
                        }
                    } else if (act.message) {
                        appendUserMessage(act.message);
                        sendPayload({ message: act.message });
                    } else if (act.action) {
                        appendUserMessage(act.label);
                        sendPayload({ action: act.action });
                    }
                });
                chipWrap.appendChild(btn);
            });
            wrap.appendChild(chipWrap);
        }

        messages.appendChild(wrap);
        scrollToBottom();
    }

    function sendPayload(payload) {
        if (activeRequestController) {
            activeRequestController.abort();
        }
        activeRequestController = new AbortController();
        var timeoutId = setTimeout(function(){
            if (activeRequestController) activeRequestController.abort();
        }, 12000);

        showTyping(true);
        payload.context = lastContext;

        fetch('/merchant-brothers/mb-assistant.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
            signal: activeRequestController.signal
        })
        .then(function(res){
            clearTimeout(timeoutId);
            if (res.status === 429) {
                return res.json().catch(function(){ return {}; }).then(function(){
                    return {
                        success: false,
                        rateLimited: true,
                        message: "You're sending messages too quickly. Please wait a few seconds and try again."
                    };
                });
            }
            if (!res.ok) throw new Error('HTTP error ' + res.status);
            return res.json();
        })
        .then(function(data){
            showTyping(false);
            if (data && data.success) {
                if (data.context_update && typeof data.context_update === 'object') {
                    Object.keys(data.context_update).forEach(function(k){
                        lastContext[k] = data.context_update[k];
                    });
                }
                appendBotMessage(data);
            } else {
                appendBotMessage({
                    message: (data && data.message) ? data.message : "MB Assistant is temporarily unavailable. Please try again or contact Merchant Brothers.",
                    suggested_actions: data && data.rateLimited
                        ? [
                            { label: 'Talk to Our Team', action: 'human_support' },
                            { label: 'Browse Catalog',   url: '/merchant-brothers/products.php' }
                        ]
                        : [
                            { label: 'Contact Support', action: 'contact' },
                            { label: 'Request a Quote', action: 'quote' }
                        ]
                });
            }
        })
        .catch(function(err){
            clearTimeout(timeoutId);
            showTyping(false);
            if (err && err.name === 'AbortError') return;
            appendBotMessage({
                message: "Unable to connect right now. Please try again in a moment or reach Merchant Brothers directly.",
                suggested_actions: [
                    { label: 'Contact Support', action: 'contact' },
                    { label: 'Request a Quote', url: '/merchant-brothers/inquiry.php' }
                ]
            });
        });
    }

    if (form) {
        form.addEventListener('submit', function(e){
            e.preventDefault();
            var q = input.value.trim();
            if (!q) return;
            appendUserMessage(q);
            input.value = '';
            sendPayload({ message: q });
        });
    }

    function showTyping(show) {
        if (typing) {
            typing.classList.toggle('hidden', !show);
        }
    }

    function scrollToBottom() {
        if (messages) {
            messages.scrollTop = messages.scrollHeight;
        }
    }

    function safeUrl(url) {
        if (!url || typeof url !== 'string') return '#';
        var trimmed = url.trim();
        if (
            trimmed.indexOf('/merchant-brothers/') === 0 ||
            trimmed.indexOf('https://wa.me/') === 0 ||
            trimmed.indexOf('mailto:') === 0 ||
            trimmed.indexOf('tel:') === 0
        ) {
            return trimmed;
        }
        return '#';
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatMarkdown(str) {
        if (!str) return '';
        var s = escapeHtml(str);
        // Safe allowlisted markdown links [Label](url)
        s = s.replace(/\[([^\]]+)\]\(((?:\/merchant-brothers\/|https:\/\/wa\.me\/|mailto:|tel:)[^)\s]+)\)/g, function(_, label, href){
            var targetAttr = href.indexOf('https://') === 0 ? ' target="_blank" rel="noopener noreferrer"' : '';
            return '<a href="' + href + '"' + targetAttr + ' class="text-brand-yellow underline underline-offset-2 hover:text-white font-semibold">' + label + '</a>';
        });
        // Inline code `text`
        s = s.replace(/`([^`]+)`/g, '<code class="bg-white/15 px-1.5 py-0.5 rounded font-mono text-[11px] text-brand-yellow">$1</code>');
        // Bold **text**
        s = s.replace(/\*\*([^*]+)\*\*/g, '<strong class="text-brand-yellow font-semibold">$1</strong>');
        // Italic *text*
        s = s.replace(/\*([^*]+)\*/g, '<em class="text-white/80">$1</em>');
        // Bullet points
        s = s.replace(/^• (.*$)/gim, '<div class="flex items-start gap-1.5 my-1"><span class="text-brand-yellow shrink-0">•</span><span>$1</span></div>');
        // Newlines
        s = s.replace(/\n/g, '<br>');
        return s;
    }

})();
</script>