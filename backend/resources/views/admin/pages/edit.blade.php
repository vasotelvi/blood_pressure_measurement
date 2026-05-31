@extends('admin.layout')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">{{ $page->exists ? 'Редактировать' : 'Создать' }} страницу</h1>
    </div>

    <form action="{{ $page->exists ? route('pages.update', $page) : route('pages.store') }}" method="POST"
        class="bg-white shadow rounded-lg p-6">
        @csrf
        @if($page->exists)
            @method('PUT')
        @endif

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700">Slug (URL)</label>
            <input type="text" name="slug" value="{{ old('slug', $page->slug) }}"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
            <p class="text-xs text-gray-500 mt-1">Например: privacy, terms, about</p>
        </div>

        <!-- Заголовки -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div>
                <label class="block text-sm font-medium text-gray-700">Заголовок (UA)</label>
                <input type="text" name="title_ua" value="{{ old('title_ua', $page->title_ua) }}"
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Заголовок (RU)</label>
                <input type="text" name="title_ru" value="{{ old('title_ru', $page->title_ru) }}"
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Заголовок (EN)</label>
                <input type="text" name="title_en" value="{{ old('title_en', $page->title_en) }}"
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
            </div>
        </div>

        <!-- Raw JSON Data for Pricing Page -->
        <div id="raw_data" 
             data-ua="{{ old('content_ua', $page->content_ua) }}" 
             data-ru="{{ old('content_ru', $page->content_ru) }}" 
             data-en="{{ old('content_en', $page->content_en) }}" 
             style="display:none;"></div>

        <!-- Контент -->
        <div id="standard_editors" class="space-y-8">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Контент (UA) - HTML</label>
                <div id="editor_ua" style="height: 300px;">{!! old('content_ua', $page->content_ua) !!}</div>
                <input type="hidden" name="content_ua" id="content_ua">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Контент (RU) - HTML</label>
                <div id="editor_ru" style="height: 300px;">{!! old('content_ru', $page->content_ru) !!}</div>
                <input type="hidden" name="content_ru" id="content_ru">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Контент (EN) - HTML</label>
                <div id="editor_en" style="height: 300px;">{!! old('content_en', $page->content_en) !!}</div>
                <input type="hidden" name="content_en" id="content_en">
            </div>
        </div>

        <!-- Pricing Page Constructor -->
        <div id="pricing_editor" style="display: none;" class="space-y-8">
            <!-- Header texts -->
            <div class="bg-gray-50 p-4 rounded-md border border-gray-200">
                <h3 class="font-semibold text-lg text-gray-800 mb-3">Заголовок страницы (Header)</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500">UA</label>
                        <input type="text" id="pricing_header_ua" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">RU</label>
                        <input type="text" id="pricing_header_ru" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">EN</label>
                        <input type="text" id="pricing_header_en" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Bottom block texts -->
            <div class="bg-gray-50 p-4 rounded-md border border-gray-200">
                <h3 class="font-semibold text-lg text-gray-800 mb-3">Нижний блок под карточками (Bottom block)</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500">UA</label>
                        <textarea id="pricing_bottom_ua" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">RU</label>
                        <textarea id="pricing_bottom_ru" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">EN</label>
                        <textarea id="pricing_bottom_en" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></textarea>
                    </div>
                </div>
            </div>

            <!-- Cards constructor -->
            <div class="bg-gray-50 p-4 rounded-md border border-gray-200">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-semibold text-lg text-gray-800">Карточки тарифов (Cards)</h3>
                    <button type="button" onclick="addCard()" class="bg-green-600 text-white px-3 py-1.5 rounded text-sm hover:bg-green-700 font-medium">+ Добавить карточку</button>
                </div>
                <div id="cards_list" class="space-y-6">
                    <!-- Cards list dynamically populated by JS -->
                </div>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <a href="{{ route('pages.index') }}"
                class="bg-gray-200 text-gray-700 px-4 py-2 rounded mr-3 hover:bg-gray-300">Отмена</a>
            <button type="submit" onclick="saveContent()"
                class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700">Сохранить</button>
        </div>
    </form>

    <!-- Подключение Quill JS -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <style>
        /* Иконка для кастомной кнопки просмотра исходного кода */
        .ql-snow .ql-toolbar button.ql-source {
            width: auto;
            padding: 0 5px;
        }
        .ql-snow .ql-toolbar button.ql-source::after {
            content: "< HTML >";
            font-size: 11px;
            font-weight: bold;
            color: #444;
        }
        .ql-snow .ql-toolbar button.ql-source:hover::after {
            color: #06c;
        }
    </style>
    <script>
        var toolbarOptions = [
            ['bold', 'italic', 'underline', 'strike'],        // toggled buttons
            ['blockquote', 'code-block'],
            [{ 'header': [1, 2, 3, 4, 5, 6, false] }],        // dropdown with headers
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            [{ 'color': [] }, { 'background': [] }],          // dropdown with defaults from theme
            [{ 'align': [] }],
            ['link', 'image'],
            ['clean'],                                        // remove formatting button
            ['source']                                        // custom button for HTML edit
        ];

        function sourceHandler() {
            var qlEditor = this.quill.container.querySelector('.ql-editor');
            var txtArea = this.quill.container.querySelector('.source-textarea');
            
            if (!txtArea) {
                txtArea = document.createElement('textarea');
                txtArea.className = 'source-textarea w-full p-4 font-mono text-sm resize-none focus:outline-none';
                txtArea.style.height = '100%';
                txtArea.style.border = 'none';
                txtArea.style.display = 'none';
                this.quill.container.appendChild(txtArea);
            }
            
            if (txtArea.style.display === 'none') {
                // Включаем режим HTML
                var html = qlEditor.innerHTML;
                txtArea.value = html;
                qlEditor.style.display = 'none';
                txtArea.style.display = 'block';
            } else {
                // Возвращаемся в визуальный режим
                qlEditor.innerHTML = txtArea.value;
                txtArea.style.display = 'none';
                qlEditor.style.display = 'block';
            }
        }

        var options = {
            theme: 'snow',
            modules: { 
                toolbar: {
                    container: toolbarOptions,
                    handlers: {
                        'source': sourceHandler
                    }
                } 
            }
        };

        var quill_ua = new Quill('#editor_ua', options);
        var quill_ru = new Quill('#editor_ru', options);
        var quill_en = new Quill('#editor_en', options);

        function saveContent() {
            var slugInput = document.querySelector('input[name="slug"]');
            if (slugInput && slugInput.value === 'pricing') {
                serializePricing();
                return;
            }

            // Если активен HTML-режим, нужно перенести изменения в редактор перед сохранением
            [quill_ua, quill_ru, quill_en].forEach(function(q) {
                var txtArea = q.container.querySelector('.source-textarea');
                if (txtArea && txtArea.style.display !== 'none') {
                    q.root.innerHTML = txtArea.value;
                }
            });

            document.getElementById('content_ua').value = quill_ua.root.innerHTML;
            document.getElementById('content_ru').value = quill_ru.root.innerHTML;
            document.getElementById('content_en').value = quill_en.root.innerHTML;
        }

        // --- PRICING PAGE CONSTRUCTOR LOGIC ---
        let pricingCards = [];

        function toggleEditorMode() {
            const slugInput = document.querySelector('input[name="slug"]');
            const standardEditors = document.getElementById('standard_editors');
            const pricingEditor = document.getElementById('pricing_editor');

            if (slugInput && slugInput.value === 'pricing') {
                standardEditors.style.display = 'none';
                pricingEditor.style.display = 'block';
            } else {
                standardEditors.style.display = 'block';
                pricingEditor.style.display = 'none';
            }
        }

        function renderCards() {
            const container = document.getElementById('cards_list');
            container.innerHTML = '';

            pricingCards.forEach((card, cardIndex) => {
                const cardEl = document.createElement('div');
                cardEl.className = 'p-4 bg-white rounded-md border border-gray-300 shadow-sm relative space-y-4';

                cardEl.innerHTML = `
                    <div class="flex justify-between items-center border-b pb-2 mb-2">
                        <div class="flex items-center space-x-2">
                            <h4 class="font-bold text-gray-700 text-sm">Карточка #${cardIndex + 1}</h4>
                            <span class="text-xs bg-gray-100 px-2 py-0.5 rounded text-gray-600 font-mono">slug: ${card.slug || 'free'}</span>
                        </div>
                        <div class="flex items-center space-x-4">
                            <button type="button" onclick="deleteCard(${cardIndex})" class="text-red-600 hover:text-red-800 text-xs font-semibold">Удалить</button>
                        </div>
                    </div>

                    <!-- Card Grid -->
                    <div class="grid grid-cols-1 gap-4">
                        <!-- Names -->
                        <div class="space-y-2">
                            <span class="block text-xs font-bold text-gray-500 uppercase tracking-wide">Название карточки</span>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[10px] text-gray-400">UA</label>
                                    <input type="text" value="${escapeHtml(card.name_ua)}" oninput="updateCardField(${cardIndex}, 'name_ua', this.value)" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-gray-400">RU</label>
                                    <input type="text" value="${escapeHtml(card.name_ru)}" oninput="updateCardField(${cardIndex}, 'name_ru', this.value)" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-gray-400">EN</label>
                                    <input type="text" value="${escapeHtml(card.name_en)}" oninput="updateCardField(${cardIndex}, 'name_en', this.value)" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Features section -->
                    <div class="border-t pt-4 mt-4">
                        <div class="flex justify-between items-center mb-2">
                            <span class="block text-xs font-bold text-gray-500 uppercase tracking-wide">Поля (Иконка: Описание)</span>
                            <button type="button" onclick="addFeature(${cardIndex})" class="text-indigo-600 hover:text-indigo-800 text-xs font-semibold">+ Добавить поле</button>
                        </div>
                        <div class="space-y-3" id="features_list_${cardIndex}">
                            <!-- Features rendered here -->
                        </div>
                    </div>
                `;

                container.appendChild(cardEl);

                const featuresContainer = document.getElementById(`features_list_${cardIndex}`);
                card.features.forEach((feature, featureIndex) => {
                    const featEl = document.createElement('div');
                    featEl.className = 'flex flex-col md:flex-row items-start md:items-center space-y-2 md:space-y-0 md:space-x-3 bg-gray-50 p-2.5 rounded border border-gray-200';

                    featEl.innerHTML = `
                        <!-- Icon -->
                        <div class="w-full md:w-1/4">
                            <label class="block text-[10px] text-gray-400 uppercase">Иконка</label>
                            <select onchange="updateFeatureField(${cardIndex}, ${featureIndex}, 'icon', this.value)" class="mt-0.5 block w-full border-gray-300 rounded-md shadow-sm text-xs">
                                <option value="check" ${feature.icon === 'check' ? 'selected' : ''}>check (Галочка)</option>
                                <option value="close" ${feature.icon === 'close' ? 'selected' : ''}>close (Крестик)</option>
                                <option value="star" ${feature.icon === 'star' ? 'selected' : ''}>star (Звезда)</option>
                                <option value="sync" ${feature.icon === 'sync' ? 'selected' : ''}>sync (Синхронизация)</option>
                                <option value="cloud" ${feature.icon === 'cloud' ? 'selected' : ''}>cloud (Облако)</option>
                                <option value="security" ${feature.icon === 'security' ? 'selected' : ''}>security (Безопасность/Ключ)</option>
                                <option value="contact_support" ${feature.icon === 'contact_support' ? 'selected' : ''}>contact_support (Поддержка)</option>
                            </select>
                        </div>

                        <!-- Descriptions -->
                        <div class="flex-1 grid grid-cols-1 md:grid-cols-3 gap-2 w-full">
                            <div>
                                <label class="block text-[10px] text-gray-400 uppercase">Описание UA</label>
                                <input type="text" value="${escapeHtml(feature.desc_ua)}" oninput="updateFeatureField(${cardIndex}, ${featureIndex}, 'desc_ua', this.value)" class="mt-0.5 block w-full border-gray-300 rounded-md shadow-sm text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-gray-400 uppercase">Описание RU</label>
                                <input type="text" value="${escapeHtml(feature.desc_ru)}" oninput="updateFeatureField(${cardIndex}, ${featureIndex}, 'desc_ru', this.value)" class="mt-0.5 block w-full border-gray-300 rounded-md shadow-sm text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-gray-400 uppercase">Описание EN</label>
                                <input type="text" value="${escapeHtml(feature.desc_en)}" oninput="updateFeatureField(${cardIndex}, ${featureIndex}, 'desc_en', this.value)" class="mt-0.5 block w-full border-gray-300 rounded-md shadow-sm text-xs">
                            </div>
                        </div>

                        <!-- Remove Feature -->
                        <div class="self-end md:self-center">
                            <button type="button" onclick="deleteFeature(${cardIndex}, ${featureIndex})" class="text-red-600 hover:text-red-800 text-xs font-semibold md:mt-4 block">Удалить</button>
                        </div>
                    `;

                    featuresContainer.appendChild(featEl);
                });
            });
        }

        function escapeHtml(text) {
            if (!text) return '';
            return text
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        function deleteCard(cardIndex) {
            if (confirm('Удалить эту карточку?')) {
                pricingCards.splice(cardIndex, 1);
                renderCards();
            }
        }

        function updateCardField(cardIndex, field, value) {
            pricingCards[cardIndex][field] = value;
        }

        function addCard() {
            pricingCards.push({
                slug: '',
                name_ua: '',
                name_ru: '',
                name_en: '',
                price_ua: '',
                price_ru: '',
                price_en: '',
                enabled: true,
                features: []
            });
            renderCards();
        }

        function addFeature(cardIndex) {
            pricingCards[cardIndex].features.push({
                icon: 'check',
                desc_ua: '',
                desc_ru: '',
                desc_en: ''
            });
            renderCards();
        }

        function updateFeatureField(cardIndex, featureIndex, field, value) {
            pricingCards[cardIndex].features[featureIndex][field] = value;
        }

        function deleteFeature(cardIndex, featureIndex) {
            pricingCards[cardIndex].features.splice(featureIndex, 1);
            renderCards();
        }

        function serializePricing() {
            const headerUa = document.getElementById('pricing_header_ua').value;
            const headerRu = document.getElementById('pricing_header_ru').value;
            const headerEn = document.getElementById('pricing_header_en').value;

            const bottomUa = document.getElementById('pricing_bottom_ua').value;
            const bottomRu = document.getElementById('pricing_bottom_ru').value;
            const bottomEn = document.getElementById('pricing_bottom_en').value;

            const cardsUa = [];
            const cardsRu = [];
            const cardsEn = [];

            pricingCards.forEach(card => {
                const featuresUa = card.features.map(f => ({ icon: f.icon, desc: f.desc_ua }));
                const featuresRu = card.features.map(f => ({ icon: f.icon, desc: f.desc_ru }));
                const featuresEn = card.features.map(f => ({ icon: f.icon, desc: f.desc_en }));

                cardsUa.push({
                    slug: card.slug || 'free',
                    name: card.name_ua,
                    price: card.price_ua,
                    enabled: !!card.enabled,
                    features: featuresUa
                });

                cardsRu.push({
                    slug: card.slug || 'free',
                    name: card.name_ru,
                    price: card.price_ru,
                    enabled: !!card.enabled,
                    features: featuresRu
                });

                cardsEn.push({
                    slug: card.slug || 'free',
                    name: card.name_en,
                    price: card.price_en,
                    enabled: !!card.enabled,
                    features: featuresEn
                });
            });

            const contentUaObj = {
                header: headerUa,
                bottom_block: bottomUa,
                cards: cardsUa
            };

            const contentRuObj = {
                header: headerRu,
                bottom_block: bottomRu,
                cards: cardsRu
            };

            const contentEnObj = {
                header: headerEn,
                bottom_block: bottomEn,
                cards: cardsEn
            };

            document.getElementById('content_ua').value = JSON.stringify(contentUaObj);
            document.getElementById('content_ru').value = JSON.stringify(contentRuObj);
            document.getElementById('content_en').value = JSON.stringify(contentEnObj);
        }

        // On load
        document.addEventListener('DOMContentLoaded', function() {
            const slugInput = document.querySelector('input[name="slug"]');
            if (slugInput) {
                slugInput.addEventListener('input', toggleEditorMode);
                toggleEditorMode();
            }
            
            const rawDiv = document.getElementById('raw_data');
            if (rawDiv) {
                let contentUa = null;
                let contentRu = null;
                let contentEn = null;
                try {
                    contentUa = rawDiv.dataset.ua ? JSON.parse(rawDiv.dataset.ua) : null;
                } catch(e) {}
                try {
                    contentRu = rawDiv.dataset.ru ? JSON.parse(rawDiv.dataset.ru) : null;
                } catch(e) {}
                try {
                    contentEn = rawDiv.dataset.en ? JSON.parse(rawDiv.dataset.en) : null;
                } catch(e) {}

                if (contentUa) {
                    document.getElementById('pricing_header_ua').value = contentUa.header || '';
                    document.getElementById('pricing_bottom_ua').value = contentUa.bottom_block || '';
                }
                if (contentRu) {
                    document.getElementById('pricing_header_ru').value = contentRu.header || '';
                    document.getElementById('pricing_bottom_ru').value = contentRu.bottom_block || '';
                }
                if (contentEn) {
                    document.getElementById('pricing_header_en').value = contentEn.header || '';
                    document.getElementById('pricing_bottom_en').value = contentEn.bottom_block || '';
                }

                // Merge cards
                const cards = [];
                const uaCards = contentUa?.cards || [];
                const ruCards = contentRu?.cards || [];
                const enCards = contentEn?.cards || [];

                const maxLen = Math.max(uaCards.length, ruCards.length, enCards.length);
                for (let i = 0; i < maxLen; i++) {
                    const uaC = uaCards[i] || {};
                    const ruC = ruCards[i] || {};
                    const enC = enCards[i] || {};

                    const card = {
                        slug: uaC.slug || ruC.slug || enC.slug || '',
                        name_ua: uaC.name || '',
                        name_ru: ruC.name || '',
                        name_en: enC.name || '',
                        price_ua: uaC.price || '',
                        price_ru: ruC.price || '',
                        price_en: enC.price || '',
                        enabled: (uaC.enabled !== undefined) ? uaC.enabled : ((ruC.enabled !== undefined) ? ruC.enabled : (enC.enabled ?? true)),
                        features: []
                    };

                    const maxFeatures = Math.max(
                        uaC.features?.length || 0,
                        ruC.features?.length || 0,
                        enC.features?.length || 0
                    );

                    for (let j = 0; j < maxFeatures; j++) {
                        const uaF = uaC.features?.[j] || {};
                        const ruF = ruC.features?.[j] || {};
                        const enF = enC.features?.[j] || {};

                        card.features.push({
                            icon: uaF.icon || ruF.icon || enF.icon || 'check',
                            desc_ua: uaF.desc || '',
                            desc_ru: ruF.desc || '',
                            desc_en: enF.desc || ''
                        });
                    }

                    cards.push(card);
                }
                pricingCards = cards;
                renderCards();
            }
        });
    </script>
@endsection