</main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    <!-- Floating Chatbot Launcher -->
    <button id="chatbotLauncher" class="btn btn-primary rounded-circle" style="position: fixed; right: 20px; bottom: 20px; width: 56px; height: 56px; z-index: 1050; box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);">
        <i class="fas fa-robot"></i>
    </button>
    <!-- Chatbot Modal -->
    <div class="modal fade" id="chatbotModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-robot me-2"></i>Assistant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="max-height:60vh; overflow-y:auto;">
                    <div id="cbMessages">
                        <div class="mb-3 text-muted small">Type your question below. I’ll do my best to help.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <form id="cbForm" class="w-100">
                        <div class="input-group">
                            <input type="text" class="form-control" id="cbInput" placeholder="Ask anything..." required>
                            <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>
    (function(){
        const launcher = document.getElementById('chatbotLauncher');
        const modalEl = document.getElementById('chatbotModal');
        if (!launcher || !modalEl) return;
        const bsModal = new bootstrap.Modal(modalEl);
        launcher.addEventListener('click', () => bsModal.show());
        const form = document.getElementById('cbForm');
        const input = document.getElementById('cbInput');
        const box = document.getElementById('cbMessages');
        const append = (html) => { const d = document.createElement('div'); d.innerHTML = html; box.appendChild(d); box.scrollTop = box.scrollHeight; };
        form.addEventListener('submit', function(e){
            e.preventDefault();
            const q = (input.value||'').trim(); if (!q) return;
            const uid = 'cb_'+Date.now().toString(36)+Math.random().toString(36).slice(2,6);
            append(`<div class='mb-2 text-end'><span class='badge bg-primary'>You</span><div>${q.replace(/</g,'&lt;')}</div></div>`);
            input.value='';
            append(`<div class='mb-2' id='${uid}'><span class='text-muted'>Assistant is typing...</span></div>`);
            const btn = form.querySelector('button[type="submit"]');
            const oldHtml = btn ? btn.innerHTML : '';
            if (btn) { btn.disabled = true; btn.innerHTML = 'Processing…'; }
            const params = new URLSearchParams();
            params.append('message', q);
            fetch('../../api/chatbot.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: params.toString() })
                .then(r => r.json())
                .then(data => {
                    const holder = document.getElementById(uid); if (holder) holder.remove();
                    const a = (data && data.answer) ? data.answer : 'Sorry, I could not process that.';
                    append(`<div class='mb-2'><span class='badge bg-secondary'>Assistant</span><div>${a.replace(/</g,'&lt;').replace(/\n/g,'<br>')}</div></div>`);
                })
                .catch(() => {
                    const holder = document.getElementById(uid); if (holder) holder.remove();
                    append(`<div class='mb-2 text-danger'>Network error. Please try again.</div>`);
                })
                .finally(() => { if (btn) { btn.disabled = false; btn.innerHTML = oldHtml || '<i class="fas fa-paper-plane"></i>'; } });
        });
    })();
    </script>
</body>
</html>