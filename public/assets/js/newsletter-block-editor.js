/**
 * Medium.com / Gutenberg-style Block Editor for PropertyKoi Newsletter Campaigns.
 * Compiles structured editorial blocks into clean, email-safe inline HTML.
 */
window.nlBlockEditor = function (cfg) {
    const uid = () => 'b_' + Math.random().toString(36).slice(2, 10);

    const BLOCK_TYPES = [
        { type: 'paragraph', icon: '📝', label: 'প্যারাগ্রাফ', desc: 'সাধারণ লেখা লিখুন' },
        { type: 'heading1', icon: 'H1', label: 'বড় শিরোনাম', desc: 'মূল হেডিং' },
        { type: 'heading2', icon: 'H2', label: 'শিরোনাম', desc: 'সেকশন হেডিং' },
        { type: 'heading3', icon: 'H3', label: 'উপ-শিরোনাম', desc: 'ছোট হেডিং' },
        { type: 'image', icon: '🖼️', label: 'ছবি (Image)', desc: 'ছবির URL ও ক্যাপশন' },
        { type: 'quote', icon: '❝', label: 'উদ্ধৃতি / নোট', desc: 'হাইলাইট করা বক্স' },
        { type: 'list', icon: '•', label: 'তালিকা (List)', desc: 'বুলেট পয়েন্ট তালিকা' },
        { type: 'button', icon: '🔘', label: 'বাটন (CTA)', desc: 'লিংকসহ রঙিন বাটন' },
        { type: 'divider', icon: '―', label: 'ডিভাইডার', desc: 'সেকশন আলাদা করার রেখা' },
        { type: 'guide_card', icon: '📰', label: 'গাইড কার্ড', desc: 'প্রপার্টি গাইড ব্লগ কার্ড' },
        { type: 'property_card', icon: '🏠', label: 'প্রপার্টি কার্ড', desc: 'প্রপার্টি অফার কার্ড' },
        { type: 'two_col', icon: '⊞', label: 'দুই কলাম', desc: 'পাশাপাশি দুটি বক্স' },
    ];

    function makeBlock(type, overrides = {}) {
        const base = { id: uid(), type };
        switch (type) {
            case 'heading1':
                return Object.assign(base, { html: '' }, overrides);
            case 'heading2':
                return Object.assign(base, { html: '' }, overrides);
            case 'heading3':
                return Object.assign(base, { html: '' }, overrides);
            case 'quote':
                return Object.assign(base, { html: '' }, overrides);
            case 'list':
                return Object.assign(base, { items: [''] }, overrides);
            case 'image':
                return Object.assign(base, { url: '', alt: '', caption: '' }, overrides);
            case 'button':
                return Object.assign(base, { text: 'বিস্তারিত দেখুন →', url: cfg.appUrl || '', color: '#059669' }, overrides);
            case 'divider':
                return Object.assign(base, {}, overrides);
            case 'guide_card':
                return Object.assign(base, { title: 'প্রপার্টি গাইড শিরোনাম', excerpt: 'গাইডের সংক্ষিপ্ত বিবরণ লিখুন...', url: (cfg.appUrl || '') + '/guides', image: '' }, overrides);
            case 'property_card':
                return Object.assign(base, { title: 'আফতাবনগর প্রপার্টি অফার', details: 'ব্লক, কাঠা/স্কয়ারফিট ও মূল্য...', url: cfg.appUrl || '' }, overrides);
            case 'two_col':
                return Object.assign(base, { left: 'বাম কলামের লেখা...', right: 'ডান কলামের লেখা...' }, overrides);
            default:
                return Object.assign(base, { type: 'paragraph', html: '' }, overrides);
        }
    }

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function compileBlock(b) {
        switch (b.type) {
            case 'heading1':
                return `<h1 style="font-size:26px;line-height:1.3;font-weight:800;color:#0f172a;margin:24px 0 12px 0;">${b.html || ''}</h1>`;
            case 'heading2':
                return `<h2 style="font-size:21px;line-height:1.35;font-weight:800;color:#0f172a;margin:22px 0 10px 0;">${b.html || ''}</h2>`;
            case 'heading3':
                return `<h3 style="font-size:17px;line-height:1.4;font-weight:700;color:#0f172a;margin:18px 0 8px 0;">${b.html || ''}</h3>`;
            case 'quote':
                return `<blockquote style="margin:18px 0;padding:14px 18px;border-left:4px solid #059669;background:#f8fafc;color:#334155;font-size:15px;line-height:1.75;border-radius:0 8px 8px 0;">${b.html || ''}</blockquote>`;
            case 'list': {
                const lis = (b.items || []).filter(i => String(i).trim() !== '').map(i => `<li style="margin-bottom:6px;line-height:1.75;">${i}</li>`).join('');
                return lis ? `<ul style="margin:0 0 16px 0;padding-left:22px;color:#334155;font-size:15px;">${lis}</ul>` : '';
            }
            case 'image': {
                if (!b.url) return '';
                const cap = b.caption ? `<div style="font-size:12px;color:#64748b;text-align:center;margin-top:6px;">${esc(b.caption)}</div>` : '';
                return `<div style="margin:18px 0;"><img src="${esc(b.url)}" alt="${esc(b.alt || b.caption || '')}" style="width:100%;max-width:600px;height:auto;border-radius:10px;display:block;" />${cap}</div>`;
            }
            case 'button':
                return `<table cellpadding="0" cellspacing="0" style="margin:20px 0;"><tr><td style="background:${esc(b.color || '#059669')};border-radius:10px;padding:12px 24px;"><a href="${esc(b.url || '#')}" style="color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;display:inline-block;">${esc(b.text || 'বিস্তারিত দেখুন')}</a></td></tr></table>`;
            case 'divider':
                return `<hr style="border:0;border-top:1px solid #e2e8f0;margin:24px 0;" />`;
            case 'guide_card': {
                const img = b.image ? `<img src="${esc(b.image)}" alt="${esc(b.title)}" style="width:100%;max-width:568px;height:auto;border-radius:8px;margin-bottom:12px;display:block;" />` : '';
                return `<table width="100%" cellpadding="16" style="border:1px solid #e2e8f0;border-radius:12px;margin:18px 0;background:#ffffff;"><tr><td>${img}<h3 style="margin:0 0 8px 0;font-size:18px;color:#0f172a;">${esc(b.title)}</h3><p style="margin:0 0 12px 0;font-size:14px;line-height:1.7;color:#475569;">${esc(b.excerpt)}</p><a href="${esc(b.url || '#')}" style="color:#059669;font-weight:bold;text-decoration:none;font-size:14px;">পুরো গাইড পড়ুন &rarr;</a></td></tr></table>`;
            }
            case 'property_card':
                return `<table width="100%" cellpadding="16" style="border:1px solid #a7f3d0;background:#ecfdf5;border-radius:12px;margin:18px 0;"><tr><td><div style="font-size:11px;font-weight:bold;color:#047857;margin-bottom:4px;">PROPERTYKOI FEATURED</div><h3 style="margin:0 0 8px 0;font-size:18px;color:#064e3b;">${esc(b.title)}</h3><p style="margin:0 0 12px 0;font-size:14px;line-height:1.7;color:#065f46;">${esc(b.details)}</p><a href="${esc(b.url || '#')}" style="color:#047857;font-weight:bold;text-decoration:none;font-size:14px;">প্রপার্টি দেখুন &rarr;</a></td></tr></table>`;
            case 'two_col':
                return `<table width="100%" cellpadding="10" cellspacing="0" style="margin:16px 0;"><tr><td width="50%" valign="top" style="background:#f8fafc;border-radius:8px;font-size:14px;line-height:1.7;color:#334155;">${esc(b.left)}</td><td width="50%" valign="top" style="background:#f8fafc;border-radius:8px;font-size:14px;line-height:1.7;color:#334155;">${esc(b.right)}</td></tr></table>`;
            default:
                return (b.html && b.html.trim() !== '') ? `<p style="font-size:16px;line-height:1.85;color:#334155;margin:0 0 14px 0;">${b.html}</p>` : '';
        }
    }

    function parseExistingHtmlToBlocks(html) {
        if (!html || !html.trim()) {
            return [makeBlock('paragraph', { html: 'হ্যালো %name|বন্ধু%,' }), makeBlock('paragraph', { html: '' })];
        }
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const nodes = Array.from(doc.body.children);
        if (!nodes.length) {
            return [makeBlock('paragraph', { html: html })];
        }
        const blocks = [];
        for (const el of nodes) {
            const tag = el.tagName.toLowerCase();
            if (tag === 'h1') blocks.push(makeBlock('heading1', { html: el.innerHTML }));
            else if (tag === 'h2') blocks.push(makeBlock('heading2', { html: el.innerHTML }));
            else if (tag === 'h3') blocks.push(makeBlock('heading3', { html: el.innerHTML }));
            else if (tag === 'blockquote') blocks.push(makeBlock('quote', { html: el.innerHTML }));
            else if (tag === 'hr') blocks.push(makeBlock('divider'));
            else if (tag === 'ul' || tag === 'ol') {
                const items = Array.from(el.querySelectorAll('li')).map(li => li.innerHTML);
                blocks.push(makeBlock('list', { items: items.length ? items : [''] }));
            } else if (tag === 'p') {
                blocks.push(makeBlock('paragraph', { html: el.innerHTML }));
            } else {
                // Complex HTML (e.g. auto-generated guide layout): keep rawHtmlMode
                return null;
            }
        }
        return blocks.length ? blocks : [makeBlock('paragraph', { html: '' })];
    }

    const initialHtml = cfg.initialHtml || '';
    const parsed = parseExistingHtmlToBlocks(initialHtml);
    const startInHtmlMode = (cfg.campaignType === 'blog' && initialHtml.trim() !== '') || (initialHtml.trim() !== '' && parsed === null);

    return {
        mode: startInHtmlMode ? 'html' : 'visual',
        locked: !!cfg.locked,
        blockTypes: BLOCK_TYPES,
        recentGuides: cfg.recentGuides || [],
        blocks: parsed || [makeBlock('paragraph', { html: '' })],
        rawHtml: initialHtml,
        slashMenuOpen: false,
        slashIndex: null,
        slashQuery: '',
        dragIdx: null,
        toolbarVisible: false,
        toolbarTop: 0,
        toolbarLeft: 0,

        init() {
            if (this.mode === 'visual' && !this.rawHtml.trim()) {
                this.syncToRawHtml();
            }
            const form = document.getElementById('nl-campaign-form');
            if (form) {
                form.addEventListener('submit', () => {
                    if (this.mode === 'visual') {
                        this.syncToRawHtml();
                    }
                });
            }
        },

        get filteredBlockTypes() {
            const q = this.slashQuery.trim().toLowerCase();
            if (!q) return this.blockTypes;
            return this.blockTypes.filter(t =>
                t.label.toLowerCase().includes(q) ||
                t.type.toLowerCase().includes(q) ||
                t.desc.toLowerCase().includes(q)
            );
        },

        compileAll() {
            const inner = this.blocks.map(compileBlock).filter(Boolean).join('\n');
            return `<div style="max-width:620px;margin:0 auto;font-family:sans-serif;color:#0f172a;">\n${inner}\n</div>`;
        },

        syncToRawHtml() {
            this.rawHtml = this.compileAll();
        },

        switchMode(nextMode) {
            if (this.mode === 'visual' && nextMode !== 'visual') {
                this.syncToRawHtml();
            }
            this.mode = nextMode;
            this.slashMenuOpen = false;
            this.toolbarVisible = false;
        },

        openInserter(idx) {
            this.slashIndex = idx;
            this.slashQuery = '';
            this.slashMenuOpen = true;
        },

        insertBlockAfter(type, idx = null) {
            const pos = idx === null ? this.blocks.length - 1 : idx;
            const current = this.blocks[pos];
            // Replace empty slash-command paragraph directly
            if (current && current.type === 'paragraph' && (current.html === '' || current.html.startsWith('/'))) {
                this.blocks.splice(pos, 1, makeBlock(type));
                this.slashMenuOpen = false;
                this.$nextTick(() => this.focusBlock(pos));
                return;
            }
            this.blocks.splice(pos + 1, 0, makeBlock(type));
            this.slashMenuOpen = false;
            this.$nextTick(() => this.focusBlock(pos + 1));
        },

        insertGuideFromDb(guide) {
            const pos = this.slashIndex === null ? this.blocks.length - 1 : this.slashIndex;
            const b = makeBlock('guide_card', {
                title: guide.title,
                excerpt: guide.excerpt || '',
                url: guide.url,
                image: guide.cover_url || ''
            });
            this.blocks.splice(pos + 1, 0, b);
            this.slashMenuOpen = false;
            this.syncToRawHtml();
        },

        onEditableInput(idx, e) {
            const html = e.target.innerHTML;
            this.blocks[idx].html = html;
            const text = (e.target.innerText || '').trim();
            if (this.blocks[idx].type === 'paragraph' && text.startsWith('/')) {
                this.slashIndex = idx;
                this.slashQuery = text.slice(1);
                this.slashMenuOpen = true;
            } else if (this.slashMenuOpen && this.slashIndex === idx) {
                this.slashMenuOpen = false;
            }
        },

        onEditableKeydown(idx, e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                if (this.slashMenuOpen && this.filteredBlockTypes.length > 0) {
                    e.preventDefault();
                    this.insertBlockAfter(this.filteredBlockTypes[0].type, idx);
                    return;
                }
                e.preventDefault();
                this.blocks.splice(idx + 1, 0, makeBlock('paragraph'));
                this.$nextTick(() => this.focusBlock(idx + 1));
            } else if (e.key === 'Backspace') {
                const text = (e.target.innerText || '').trim();
                if (text === '' && this.blocks.length > 1) {
                    e.preventDefault();
                    this.blocks.splice(idx, 1);
                    this.$nextTick(() => this.focusBlock(Math.max(0, idx - 1)));
                }
            } else if (e.key === 'Escape') {
                this.slashMenuOpen = false;
            }
        },

        focusBlock(idx) {
            const el = document.querySelector(`[data-block-editable="${idx}"]`);
            if (el) {
                el.focus();
            }
        },

        moveUp(idx) {
            if (idx <= 0) return;
            const item = this.blocks.splice(idx, 1)[0];
            this.blocks.splice(idx - 1, 0, item);
        },

        moveDown(idx) {
            if (idx >= this.blocks.length - 1) return;
            const item = this.blocks.splice(idx, 1)[0];
            this.blocks.splice(idx + 1, 0, item);
        },

        duplicateBlock(idx) {
            const copy = JSON.parse(JSON.stringify(this.blocks[idx]));
            copy.id = uid();
            this.blocks.splice(idx + 1, 0, copy);
        },

        removeBlock(idx) {
            if (this.blocks.length <= 1) {
                this.blocks = [makeBlock('paragraph')];
                return;
            }
            this.blocks.splice(idx, 1);
        },

        dropAt(targetIdx) {
            if (this.dragIdx === null || this.dragIdx === targetIdx) return;
            const item = this.blocks.splice(this.dragIdx, 1)[0];
            this.blocks.splice(targetIdx, 0, item);
            this.dragIdx = null;
        },

        checkSelection() {
            const sel = window.getSelection();
            if (!sel || sel.isCollapsed || !sel.toString().trim()) {
                this.toolbarVisible = false;
                return;
            }
            const range = sel.getRangeAt(0);
            const rect = range.getBoundingClientRect();
            const wrap = document.getElementById('nl-editor-canvas');
            if (!wrap) return;
            const wRect = wrap.getBoundingClientRect();
            this.toolbarTop = Math.max(0, rect.top - wRect.top - 44);
            this.toolbarLeft = Math.max(0, Math.min(wRect.width - 220, rect.left - wRect.left));
            this.toolbarVisible = true;
        },

        formatSelection(cmd) {
            if (cmd === 'createLink') {
                const url = prompt('লিংক URL লিখুন (https://...):', 'https://');
                if (url) document.execCommand('createLink', false, url);
            } else if (cmd === 'mergeName') {
                document.execCommand('insertText', false, '%name|বন্ধু%');
            } else {
                document.execCommand(cmd, false, null);
            }
            this.toolbarVisible = false;
        },
    };
};
