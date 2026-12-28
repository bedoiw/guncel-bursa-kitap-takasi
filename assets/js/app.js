/**
 * Bursa Kitap Takası — İstemci Tarafı Etkileşimleri (Vanilla JS)
 * - Mobil menü
 * - Bildirim kapatma
 * - Ana sayfa canlı arama & durum filtresi (AJAX + zarif geri dönüş)
 * - Fotoğraf yükleme önizlemesi ve boyut/tür ön-kontrolü
 * - Silme işlemi onay sorusu
 * - Panelim sekme yönetimi
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobil menü aç/kapat
    const navToggle = document.querySelector('.nav-toggle');
    const siteNav = document.querySelector('#ana-menu');
    if (navToggle && siteNav) {
        navToggle.addEventListener('click', () => {
            const acik = siteNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', acik ? 'true' : 'false');
        });
    }

    // 2. Bildirim (alert) kapatma
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertEl = btn.closest('.alert');
            if (alertEl) {
                alertEl.remove();
            }
        });
    });

    // 3. Silme onayı (data-confirm niteliği olan formlar/butonlar)
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const mesaj = form.getAttribute('data-confirm') || 'Bu işlemi onaylıyor musunuz?';
            if (!window.confirm(mesaj)) {
                e.preventDefault();
            }
        });
    });

    // 4. Fotoğraf yükleme önizlemesi ve 3 MB ön-kontrolü
    const fileInput = document.querySelector('#fotograf');
    const previewBox = document.querySelector('#fotograf-onizleme');
    const fileError = document.querySelector('#fotograf-hata');

    if (fileInput && previewBox) {
        fileInput.addEventListener('change', () => {
            if (fileError) {
                fileError.textContent = '';
            }
            const dosya = fileInput.files && fileInput.files[0];
            if (!dosya) {
                return;
            }

            const izinliTipler = ['image/jpeg', 'image/png', 'image/webp'];
            if (!izinliTipler.includes(dosya.type)) {
                if (fileError) {
                    fileError.textContent = 'Yalnızca JPG, PNG veya WEBP formatı desteklenir.';
                }
                fileInput.value = '';
                return;
            }

            if (dosya.size > 3 * 1024 * 1024) {
                if (fileError) {
                    fileError.textContent = 'Seçilen dosya 3 MB sınırını aşıyor.';
                }
                fileInput.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = (ev) => {
                previewBox.innerHTML = '';
                const img = document.createElement('img');
                img.src = String(ev.target.result || '');
                img.alt = 'Seçilen kitap fotoğrafı önizlemesi';
                previewBox.appendChild(img);
            };
            reader.readAsDataURL(dosya);
        });
    }

    // 5. Ana sayfa canlı arama ve durum filtresi
    const filterForm = document.querySelector('#filtre-formu');
    const searchInput = document.querySelector('#arama-kutusu');
    const durumSelect = document.querySelector('#durum-filtresi');
    const gridEl = document.querySelector('#kitap-vitrini');
    const countEl = document.querySelector('#sonuc-sayisi');
    const resetBtn = document.querySelector('#filtre-sifirla');

    if (filterForm && searchInput && durumSelect && gridEl) {
        let timer = null;
        let activeController = null;

        const escapeHtml = (str) => {
            const div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        };

        const kartHtmlUret = (ilan) => `
            <article class="book-card">
                <a href="ilan-detay.php?id=${encodeURIComponent(ilan.id)}" class="book-cover-link">
                    <img src="${escapeHtml(ilan.fotograf_yolu)}" alt="${escapeHtml(ilan.kitap_adi)} kapağı" loading="lazy">
                    <span class="badge ${escapeHtml(ilan.durum_sinifi)} book-cover-badge">${escapeHtml(ilan.durum)}</span>
                </a>
                <div class="book-body">
                    <h3 class="book-title">
                        <a href="ilan-detay.php?id=${encodeURIComponent(ilan.id)}">${escapeHtml(ilan.kitap_adi)}</a>
                    </h3>
                    <p class="book-author">${escapeHtml(ilan.yazar)}</p>
                    <div class="book-swap-box">
                        <span class="book-swap-label">Takas Tercihi</span>
                        <span class="book-swap-value">${escapeHtml(ilan.takas_tercihi)}</span>
                    </div>
                    <div class="book-footer">
                        <span class="book-owner" title="${escapeHtml(ilan.bolum)}">${escapeHtml(ilan.ad_soyad)}</span>
                        <span>${escapeHtml(ilan.tarih)}</span>
                    </div>
                </div>
            </article>
        `;

        const vitriniGuncelle = async () => {
            const q = searchInput.value.trim();
            const durum = durumSelect.value;

            const params = new URLSearchParams();
            if (q !== '') params.set('q', q);
            if (durum !== '') params.set('durum', durum);

            const yeniUrl = params.toString() ? `index.php?${params.toString()}` : 'index.php';
            window.history.replaceState({}, '', yeniUrl);

            if (resetBtn) {
                resetBtn.hidden = (q === '' && durum === '');
            }

            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();

            try {
                const yanit = await fetch(`api-ilanlar.php?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: activeController.signal,
                });
                if (!yanit.ok) return;
                const veri = await yanit.json();
                const ilanlar = Array.isArray(veri.ilanlar) ? veri.ilanlar : [];

                if (countEl) {
                    countEl.innerHTML = `<strong>${ilanlar.length}</strong> kitap ilanı listeleniyor`;
                }

                if (ilanlar.length === 0) {
                    gridEl.innerHTML = `
                        <div class="empty-state" style="grid-column: 1 / -1;">
                            <h3>Aramanızla eşleşen kitap bulunamadı</h3>
                            <p>Farklı bir kitap adı, yazar veya takas tercihi deneyebilir ya da durum filtresini temizleyebilirsiniz.</p>
                            <button type="button" class="btn btn-outline" id="bos-sifirla">Filtreleri Temizle</button>
                        </div>
                    `;
                    const bosBtn = document.querySelector('#bos-sifirla');
                    if (bosBtn) {
                        bosBtn.addEventListener('click', () => {
                            searchInput.value = '';
                            durumSelect.value = '';
                            vitriniGuncelle();
                        });
                    }
                    return;
                }

                gridEl.innerHTML = ilanlar.map(kartHtmlUret).join('');
            } catch (err) {
                if (err.name !== 'AbortError') {
                    // Ağ hatası olursa normal form gönderimi yine çalışır
                }
            }
        };

        searchInput.addEventListener('input', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(vitriniGuncelle, 220);
        });

        durumSelect.addEventListener('change', vitriniGuncelle);

        filterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            vitriniGuncelle();
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', (e) => {
                e.preventDefault();
                searchInput.value = '';
                durumSelect.value = '';
                vitriniGuncelle();
            });
        }
    }

    // 6. Panelim (Hesabım) Sekme Geçişi
    const tabButtons = document.querySelectorAll('.tab-btn[data-tab]');
    const tabPanels = document.querySelectorAll('.tab-panel[data-tab-panel]');
    if (tabButtons.length > 0 && tabPanels.length > 0) {
        const sekmeyiAc = (hedef) => {
            tabButtons.forEach((btn) => {
                const aktif = btn.getAttribute('data-tab') === hedef;
                btn.classList.toggle('is-active', aktif);
                btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
            });
            tabPanels.forEach((panel) => {
                const aktif = panel.getAttribute('data-tab-panel') === hedef;
                panel.classList.toggle('is-active', aktif);
            });
            const url = new URL(window.location.href);
            url.searchParams.set('sekme', hedef);
            window.history.replaceState({}, '', url.toString());
        };

        tabButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const hedef = btn.getAttribute('data-tab');
                if (hedef) sekmeyiAc(hedef);
            });
        });
    }
});
